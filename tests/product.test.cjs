const test = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");
const { parseHTML } = require(
    "linkedom",
);
const { execFileSync } = require("node:child_process");
const { randomBytes } = require("node:crypto");
const { phpExecutable } = require("../tools/php-server.cjs");
const database = "veltra_product_test_" + randomBytes(5).toString("hex");
const catalogDatabase = (code) => execFileSync(phpExecutable(), ["-r", code], {
    env: { ...process.env, VELTRA_PRODUCT_TEST_DB: database },
    encoding: "utf8",
    windowsHide: true,
});
catalogDatabase(`
    require 'autoload.php';
    $database = getenv('VELTRA_PRODUCT_TEST_DB');
    $conn->exec("CREATE DATABASE " . $database . " CHARACTER SET utf8mb4");
    try {
        $conn->exec("USE " . $database);
        $conn->exec(file_get_contents("database/schema.sql"));
        $conn->exec(file_get_contents("database/migrations/014_manage_catalog.sql"));
        $conn->exec(file_get_contents("database/migrations/023_product_deletion.sql"));
        $conn->exec(file_get_contents("database/migrations/024_variant_management.sql"));
    } catch (Throwable $error) {
        $conn->exec("DROP DATABASE " . $database);
        throw $error;
    }
`);
test.after(() => catalogDatabase(`
    require 'autoload.php';
    $database = getenv('VELTRA_PRODUCT_TEST_DB');
    if (!preg_match('/^veltra_product_test_[a-f0-9]{10}$/D', $database)) exit(1);
    $conn->exec("DROP DATABASE " . $database);
`));
const renderPhp = (file, page = null) =>
    execFileSync(
        phpExecutable(),
        [
            "-r",
            "require 'config/paths.php'; $productShopUrl=storefront_url('shop'); " +
                (page ? "$_GET['page']='" + page + "'; " : "") +
                "require '" +
                file +
                "';",
        ],
        { encoding: "utf8", env: { ...process.env, DB_NAME: database } },
    );
const html = renderPhp("index.php", "product");
const dataSource = fs.readFileSync("src/js/product-data.js", "utf8");
const controllerSource = fs.readFileSync("src/js/product.js", "utf8");
const settle = () => new Promise((resolve) => setImmediate(resolve));
async function boot(
    slug = "form-one-low",
    initial = "[]",
    failStorage = false,
    updateCatalog = null,
) {
    const { window, document } = parseHTML(html);
    const catalog = document.getElementById("veltra-catalog");
    if (updateCatalog) {
        const data = JSON.parse(catalog.textContent);
        updateCatalog(data);
        catalog.textContent = JSON.stringify(data);
    }
    const storage = new Map([["soleform_cart", initial]]);
    Object.defineProperty(document, "currentScript", {
        value: { src: "http://localhost/src/js/product-data.js" },
        configurable: true,
    });
    const localStorage = {
        getItem: (k) => storage.get(k) ?? null,
        setItem: (k, v) => {
            if (failStorage) throw Error("storage denied");
            storage.set(k, v);
        },
    };
    const context = vm.createContext({
        window,
        document,
        localStorage,
        location: {
            search: slug === null ? "" : "?slug=" + encodeURIComponent(slug),
        },
        URL,
        URLSearchParams,
        Intl,
        console,
        setTimeout: () => 0,
        clearTimeout: () => {},
    });
    document.querySelectorAll("dialog").forEach((d) => {
        d.showModal = () => {
            d.open = true;
        };
        d.close = () => {
            d.open = false;
        };
    });
    vm.runInContext(dataSource, context);
    await vm.runInContext(controllerSource, context);
    const $ = (id) => document.getElementById(id);
    const click = async (node) => {
        if (!node.disabled) node.dispatchEvent(new window.Event("click"));
        await settle();
    };
    return {
        window,
        document,
        $,
        click,
        storage,
        data: window.SoleformData,
        location: context.location,
        cart: () => JSON.parse(storage.get("soleform_cart")),
    };
}
test("catalog: unique variants and SKUs, valid ownership, matching SQL seed", async () => {
    const { data } = await boot();
    const ids = new Set(),
        skus = new Set();
    const sql = fs.readFileSync("database/schema.sql", "utf8");
    for (const p of data.products) {
        assert.equal(p.variants.length, 30);
        for (const v of p.variants) {
            assert(!ids.has(v.id));
            assert(!skus.has(v.sku));
            ids.add(v.id);
            skus.add(v.sku);
            assert(
                p.colors.some(
                    (c) => c.id === v.colorId && c.productId === p.id,
                ),
            );
            assert(data.sizes.some((s) => s.id === v.sizeId));
            assert(v.stock >= 0);
            assert(
                sql.includes(
                    "INSERT INTO product_variants VALUES (" + v.id + ",",
                ),
            );
            assert.equal(
                (await data.getVariant(p.id, v.colorId, v.sizeId)).id,
                v.id,
            );
        }
    }
    assert.equal(ids.size, 90);
    assert.equal(await data.getVariant(1, 21, 36), null);
    assert.match(
        sql,
        /FOREIGN KEY \(product_id,color_id\) REFERENCES product_colors\(product_id,id\)/,
    );
});
test("initial page, images, guide, related links, and required-size validation", async () => {
    const t = await boot();
    assert.equal(t.$("product-name").textContent, "Classic Low-Top Sneaker");
    assert.equal(t.$("product-content").hidden, false);
    assert.match(t.$("product-price").textContent, /8,200/);
    assert.equal(t.$("sizes").children.length, 10);
    assert.equal(t.$("sizes").children[0].textContent, "36");
    assert.equal(
        t.document.querySelector(".size-field legend").textContent.trim(),
        "Select Size",
    );
    assert(!/\bEU\b/.test(t.document.body.textContent));
    assert.equal(t.$("product-information").hidden, false);
    assert.equal(
        t.$("product-information").previousElementSibling.id,
        "product-content",
    );
    assert.equal(t.$("related-products").children.length, 2);
    assert(!t.$("related-products").textContent.includes("Classic Low-Top Sneaker"));
    await t.click(t.$("add-cart"));
    assert.match(t.$("selection-error").textContent, /Choose your size/);
    assert.equal(t.cart().length, 0);
    await t.click(t.$("thumbnails").children[1]);
    assert.match(t.$("gallery-caption").textContent, /sample imagery/);
    assert.equal(t.$("main-image").style.left, "-100%");
    assert(t.$("enlarge").hasAttribute("data-image-preview"));
    assert(t.$("enlarge").hasAttribute("data-image-preview-crop"));
    await t.click(t.$("guide-open"));
    assert.equal(t.$("size-guide").open, true);
    assert.equal(t.$("guide-rows").children.length, 10);
    t.$("main-image").onerror();
    assert.match(t.$("main-image").src, /placeholder.svg/);
    assert.match(t.$("main-image").alt, /unavailable/);
});
test("cart merges same variant, limits stock, and separates colors", async () => {
    const t = await boot();
    const first = t.$("sizes").querySelector("button:not([disabled])");
    await t.click(first);
    await t.click(t.$("add-cart"));
    await t.click(t.$("add-cart"));
    assert.equal(t.cart().length, 1);
    assert.equal(t.cart()[0].quantity, 2);
    assert(t.cart()[0].variantId);
    assert.equal(t.cart()[0].productId, 1);
    const v = await t.data.getVariantById(t.cart()[0].variantId);
    t.$("quantity").value = String(v.stock);
    await t.click(t.$("add-cart"));
    assert.equal(t.cart()[0].quantity, 2);
    assert.match(t.$("selection-error").textContent, /already have 2/);
    await t.click(t.$("colors").children[1]);
    assert.equal(t.$("quantity").value, "1");
    assert.equal(t.$("sizes").querySelector('[aria-pressed="true"]')?.textContent, first.textContent);
    assert.match(t.$("gallery-caption").textContent, /sample imagery/);
    assert.equal(t.$("thumbnails").children.length, 3);
    assert.equal(t.$("main-image").style.top, "-100%");
    await t.click(t.$("sizes").querySelector("button:not([disabled])"));
    await t.click(t.$("add-cart"));
    assert.equal(t.cart().length, 2);
    assert.notEqual(t.cart()[0].variantId, t.cart()[1].variantId);
    assert.equal(
        t.document.querySelector("[data-cart-count]").textContent,
        "3",
    );
});
test("Buy Now takes the selected variant and quantity to checkout without adding to cart", async () => {
    const t = await boot();
    await t.click(t.$("sizes").querySelector("button:not([disabled])"));
    t.$("quantity").value = "999";
    t.$("quantity").dispatchEvent(new t.window.Event("change"));
    assert.equal(t.$("quantity").value, t.$("quantity").max);
    assert.equal(t.$("qty-plus").disabled, true);
    t.$("quantity").value = "2";
    await t.click(t.$("buy-now"));
    const checkout = new URL(t.location.href);
    assert.equal(checkout.pathname, "/views/customer/checkout.php");
    assert.equal(checkout.searchParams.get("variant"), "10036");
    assert.equal(checkout.searchParams.get("quantity"), "2");
    assert.equal(t.cart().length, 0);
    assert.equal(t.$("order-summary"), null);
});
test("invalid slugs and sold-out products recover clearly", async () => {
    for (const slug of [null, "does-not-exist", "<script>", "placeholder-name-6"]) {
        const t = await boot(slug);
        assert.equal(t.$("product-error").hidden, false);
        assert.equal(t.$("product-content").hidden, true);
    }
    const t = await boot("ease-slip", "[]", false, catalog => {
        for (const variant of catalog.products.find(product => product.slug === "ease-slip").variants) {
            variant.stock = 0;
        }
    });
    assert.equal(t.$("sizes").querySelectorAll("button[disabled]").length, 10);
    assert.match(t.$("availability").textContent, /Sold out/);
    await t.click(t.$("add-cart"));
    assert.equal(t.cart().length, 0);
});
test("corrupt storage and blocked storage are handled", async () => {
    const corrupt = await boot("form-one-low", "{invalid");
    assert.equal(
        corrupt.document.querySelector("[data-cart-count]").hidden,
        true,
    );
    const t = await boot("form-one-low", "[]", true);
    await t.click(t.$("sizes").querySelector("button:not([disabled])"));
    await t.click(t.$("add-cart"));
    assert.match(t.$("selection-error").textContent, /could not save/);
    assert.equal(t.cart().length, 0);
});
test("PHP entries share the product body and every Shop product URL resolves", async () => {
    const shared = renderPhp("views/customer/components/product-content.php");
    const canonical = (source) => {
        const { document } = parseHTML(source);
        return [
            "main",
            "#size-guide",
            "#product-information",
            "#static-cart",
        ].map((selector) =>
            document
                .querySelector(selector)
                .outerHTML.replace(/>\s+/g, ">")
                .replace(/\s+</g, "<")
                .replace(/\s+/g, " ")
                .trim(),
        );
    };
    assert.deepEqual(canonical(html), canonical(shared));
    const { data } = await boot();
    const shop = renderPhp("index.php", "shop");
    const { document } = parseHTML(shop);
    const slugs = [...document.querySelectorAll('a[href*="page=product"]')].map(
        (a) =>
            new URL(
                a.getAttribute("href"),
                "http://localhost",
            ).searchParams.get("slug"),
    );
    assert(slugs.length >= 9);
    for (const slug of slugs) assert(await data.getProductBySlug(slug));
});

test('color prices, size overrides and customization handoff stay on the selected variant', async () => {
 const t=await boot('form-one-low','[]',false,catalog=>{const p=catalog.products.find(p=>p.slug==='form-one-low');for(const v of p.variants)v.price=v.colorId===p.colors[0].id?5000:v.sizeId===37?6500:6000;});
 assert.match(t.$('product-price').textContent,/5,000/);
 await t.click(t.$('colors').children[1]);assert.match(t.$('product-price').textContent,/6,000.*6,500/);assert.match(t.$('price-help').textContent,/exact price/);
 await t.click(t.$('sizes').children[0]);assert.match(t.$('product-price').textContent,/6,000/);
 await t.click(t.$('colors').children[0]);assert.equal(t.$('sizes').querySelector('[aria-pressed="true"]')?.textContent,'36');assert.match(t.$('product-price').textContent,/5,000/);
 await t.click(t.$('colors').children[1]);await t.click(t.$('sizes').children[1]);assert.match(t.$('product-price').textContent,/6,500/);
 await t.click(t.$('add-cart'));assert.equal(t.cart()[0].price,6500);
 await t.click(t.$('request-customization'));const target=new URL(t.location.href);assert.equal(target.searchParams.get('page'),'design-request');assert.equal(target.searchParams.get('product'),'form-one-low');assert.equal(Number(target.searchParams.get('variant')),t.cart()[0].variantId);assert.equal(t.cart().length,1);
});
test('a size unavailable in the next color clears safely and shows that color price',async()=>{
 const t=await boot('form-one-low','[]',false,catalog=>{const p=catalog.products.find(p=>p.slug==='form-one-low');for(const v of p.variants)if(v.colorId===p.colors[1].id){v.price=7300;if(v.sizeId===36)v.stock=0;}});
 await t.click(t.$('sizes').children[0]);await t.click(t.$('colors').children[1]);assert(!t.$('sizes').querySelector('[aria-pressed="true"]'));assert.match(t.$('product-price').textContent,/7,300/);
 await t.click(t.$('request-customization'));assert(!t.location.href);assert.match(t.$('selection-error').textContent,/Choose your size/);
});
