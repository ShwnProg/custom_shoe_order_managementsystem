(async function () {
    "use strict";
    const D = window.SoleformData,
        $ = (id) => document.getElementById(id);
    const money = (n) =>
        new Intl.NumberFormat("en-PH", {
            style: "currency",
            currency: "PHP",
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        }).format(n);
    const php = document.body.classList.contains("customer-page");
    const shopUrl = new URL(
        php ? "views/customer/collection.php" : "index.php?page=shop",
        D.root,
    ).href;
    const productUrl = (slug) => {
        const url = new URL(
            php ? "views/customer/product.php" : "index.php",
            D.root,
        );
        if (!php) url.searchParams.set("page", "product");
        url.searchParams.set("slug", slug);
        return url.href;
    };
    document
        .querySelectorAll("[data-shop-link]")
        .forEach((a) => (a.href = shopUrl));
    const key = "soleform_cart";
    const cartOwner = document.body.dataset.studioCustomerId || "mock-customer-soleform-001";
    const ownedItem = item => item?.customerId ? item.customerId === cartOwner : item?.type !== "custom_design";
    function readCart() {
        try {
            const data = JSON.parse(localStorage.getItem(key) || "[]");
            return Array.isArray(data)
                ? data
                      .filter(ownedItem)
                      .filter(
                          (i) =>
                              i &&
                              Number.isInteger(i.id) &&
                              typeof i.name === "string" &&
                              Number.isFinite(i.price) &&
                              i.price >= 0 &&
                              Number.isInteger(i.quantity) &&
                              i.quantity > 0,
                      )
                      .map((i) => {
                          if (i.type === "custom_design") return i;
                          const variant = D.products
                              .flatMap((p) => p.variants)
                              .find((v) => v.id === i.variantId);
                          if (!variant) return null;
                          return {
                              ...i,
                              price: variant.price,
                              stock: variant.stock,
                              quantity: Math.min(
                                  i.quantity,
                                  variant.stock,
                              ),
                          };
                      })
                      .filter((i) => i && i.quantity > 0)
                : [];
        } catch {
            return [];
        }
    }
    function badge() {
        const count = readCart().reduce((s, i) => s + i.quantity, 0);
        document.querySelectorAll("[data-cart-count]").forEach((b) => {
            b.textContent = count;
            b.hidden = count === 0;
        });
    }
    function saveCart(cart) {
        try {
            let stored;
            try { stored = JSON.parse(localStorage.getItem(key) || "[]"); }
            catch { stored = []; }
            const otherAccounts = Array.isArray(stored) ? stored.filter(item => !ownedItem(item)) : [];
            localStorage.setItem(key, JSON.stringify([...otherAccounts, ...cart.map(item => ({ ...item, customerId: cartOwner }))]));
            badge();
            return true;
        } catch {
            return false;
        }
    }
    function el(tag, text, cls) {
        const n = document.createElement(tag);
        if (text !== undefined) n.textContent = text;
        if (cls) n.className = cls;
        return n;
    }
    function openDialog(dialog) {
        if (!dialog.open) dialog.showModal();
    }
    document.querySelectorAll("dialog").forEach((dialog) => {
        dialog
            .querySelectorAll("[data-close]")
            .forEach((b) => b.addEventListener("click", () => dialog.close()));
        dialog.addEventListener("click", (e) => {
            if (e.target === dialog) {
                const r = dialog.getBoundingClientRect();
                if (
                    e.clientX < r.left ||
                    e.clientX > r.right ||
                    e.clientY < r.top ||
                    e.clientY > r.bottom
                )
                    dialog.close();
            }
        });
    });
    function renderStaticCart() {
        const area = $("static-cart-content");
        if (!area) return;
        area.replaceChildren();
        const cart = readCart();
        if (!cart.length)
            area.append(
                el(
                    "p",
                    "Your cart is empty. Choose a pair and select your size.",
                ),
            );
        cart.forEach((item) => {
            const row = el("div", undefined, "cart-preview-item");
            row.append(
                el("strong", item.name),
                el(
                    "p",
                    (item.type === "custom_design"
                        ? "Custom pair / Size " +
                          item.configuration.size +
                          " / Business review required"
                        : item.color || "Standard edition") +
                        (item.size ? " \u00b7 " + item.size : "") +
                        " \u00b7 Qty " +
                        item.quantity +
                        " \u00b7 " +
                        money(item.price * item.quantity),
                ),
            );
            const remove = el("button", "Remove");
            remove.type = "button";
            remove.addEventListener("click", () => {
                if (
                    saveCart(
                        readCart().filter(
                            (i) =>
                                (i.cartItemId || i.variantId || i.id) !==
                                (item.cartItemId || item.variantId || item.id),
                        ),
                    )
                )
                    renderStaticCart();
                else
                    area.append(
                        el(
                            "p",
                            "Your browser could not save the change. Check storage settings.",
                        ),
                    );
            });
            row.append(remove);
            area.append(row);
        });
        if (cart.length)
            area.append(
                el(
                    "p",
                    "Subtotal: " +
                        money(
                            cart.reduce((s, i) => s + i.price * i.quantity, 0),
                        ),
                ),
            );
    }
    document.querySelectorAll("[data-open-cart]").forEach((a) =>
        a.addEventListener("click", (e) => {
            e.preventDefault();
            renderStaticCart();
            openDialog($("static-cart"));
        }),
    );
    window.addEventListener("storage", () => {
        badge();
        renderStaticCart();
    });
    badge();
    // The static sample header has no account backend. Keep its controls useful.
    if (!php) {
        document
            .querySelector(".account-chip")
            ?.addEventListener("click", () => {
                location.href = new URL(
                    "views/customer/profile.php",
                    D.root,
                ).href;
            });
        document
            .querySelector('[aria-label="Notifications"]')
            ?.addEventListener("click", () => {
                const b = document.querySelector(
                    '[aria-label="Notifications"]',
                );
                b.title = "No new notifications";
                b.setAttribute("aria-label", "No new notifications");
                let n = $("notification-status");
                if (!n) {
                    n = el("span", "No new notifications");
                    n.id = "notification-status";
                    n.setAttribute("role", "status");
                    b.parentElement.append(n);
                }
                setTimeout(() => n.remove(), 2600);
            });
    }
    if (!$("product-content")) return;
    let product,
        colorId,
        sizeId = null,
        variant = null,
        currentImage = null,
        selectionVersion = 0,
        feedbackTimer;
    const slug = new URLSearchParams(location.search).get("slug");
    try {
        product = await D.getProductBySlug(slug);
    } catch {
        product = null;
    }
    if (!product) {
        $("product-error").hidden = false;
        $("crumb-category").textContent = "Product";
        $("crumb-name").textContent = "Not found";
        document.title = "Pair not found | VELTRA";
        return;
    }
    colorId = product.colors[0]?.id;
    document.title = product.name + " | VELTRA";
    $("crumb-category").textContent = product.category;
    $("crumb-name").textContent = product.name;
    $("product-category").textContent = product.category;
    $("product-name").textContent = product.name;
    $("product-price").textContent = money(product.price);
    $("product-description").textContent = product.description;
    $("product-details").closest("details").hidden = true;
    const fallback = D.asset("images/products/placeholder.svg");
    function attachImage(img, src, alt) {
        img.onerror = () => {
            img.onerror = null;
            img.style.cssText =
                "width:100%;height:100%;object-fit:contain;position:static;transform:none";
            img.src = fallback;
            img.alt = alt + " \u00b7 image unavailable";
        };
        img.src = src;
        img.alt = alt;
    }
    function viewStyle(img, image) {
        const sprite = Number.isInteger(image.spriteRow);
        img.style.position = sprite ? "absolute" : "static";
        img.style.maxWidth = sprite ? "none" : "100%";
        img.style.width = sprite ? "300%" : "100%";
        img.style.height = sprite ? "300%" : "100%";
        img.style.left = sprite ? -100 * image.spriteColumn + "%" : "auto";
        img.style.top = sprite ? -100 * image.spriteRow + "%" : "auto";
        img.style.transform = sprite
            ? "none"
            : image.view === "toe"
              ? "scale(1.8)"
              : image.view === "heel"
                ? "scale(1.8)"
                : "none";
        img.style.transformOrigin =
            image.view === "toe"
                ? "15% 68%"
                : image.view === "heel"
                  ? "85% 55%"
                  : "center";
    }

    function caption(image) {
        const color = product.colors.find((c) => c.id === colorId);
        return image.available
            ? color.name +
                  " \u00b7 " +
                  image.label +
                  (image.sample
                      ? " (sample imagery)"
                      : image.view !== "side"
                        ? " (detail crop)"
                        : "")
            : color.name +
                  " \u00b7 Product photography coming soon. Color swatch is illustrative.";
    }
    function setImage(image) {
        currentImage = image;
        attachImage(
            $("main-image"),
            image.src,
            product.name + " \u00b7 " + caption(image),
        );
        viewStyle($("main-image"), image);
        $("gallery-caption").textContent = caption(image);
        $("enlarge").setAttribute(
            "aria-label",
            "Enlarge " + product.name + " " + image.label,
        );
        document
            .querySelectorAll(".thumbnail")
            .forEach((b) =>
                b.setAttribute(
                    "aria-pressed",
                    String(Number(b.dataset.imageId) === image.id),
                ),
            );
    }
    function gallery() {
        const images = product.images.filter((i) => i.colorId === colorId);
        $("thumbnails").replaceChildren();
        images.forEach((image) => {
            const b = el("button", undefined, "thumbnail");
            b.type = "button";
            b.dataset.imageId = image.id;
            b.setAttribute(
                "aria-label",
                image.label +
                    (image.available ? "" : " \u00b7 photography pending"),
            );
            b.setAttribute("aria-pressed", "false");
            const img = el("img");
            img.width = 100;
            img.height = 80;
            attachImage(img, image.src, "");
            viewStyle(img, image);
            b.append(img);
            b.addEventListener("click", () => setImage(image));
            $("thumbnails").append(b);
        });
        if (images.length) setImage(images[0]);
    }
    $("enlarge").addEventListener("click", () => {
        if (!currentImage) return;
        $("viewer-title").textContent = product.name;
        attachImage(
            $("viewer-image"),
            currentImage.src,
            product.name + " \u00b7 " + caption(currentImage),
        );
        viewStyle($("viewer-image"), currentImage);
        $("viewer-caption").textContent = caption(currentImage);
        openDialog($("image-viewer"));
    });
    function quantityMax() {
        return variant ? Math.max(0, variant.stock) : 0;
    }
    function refreshQuantity() {
        const max = quantityMax(),
            input = $("quantity");
        input.max = String(Math.max(1, max));
        const raw = Number(input.value);
        input.value = String(
            Math.max(
                1,
                Math.min(max || 1, Number.isFinite(raw) ? Math.floor(raw) : 1),
            ),
        );
        input.disabled = !max;
        $("qty-minus").disabled = !max || Number(input.value) <= 1;
        $("qty-plus").disabled = !max || Number(input.value) >= max;
    }
    function sizeLabel(id) {
        return D.sizes.find((s) => s.id === id)?.eu ?? id;
    }
    function availability() {
        $("availability").textContent = variant
            ? variant.stock
                ? variant.stock + " pairs available \u00b7 " + sizeLabel(sizeId)
                : "This size is currently unavailable"
            : product.variants.some((v) => v.stock > 0 && v.colorId === colorId)
              ? "Select a size to check stock"
              : "Sold out in this color";
        $("availability").style.color = variant?.stock
            ? "var(--success)"
            : "var(--text-secondary)";
        const colorVariants = product.variants.filter(v => v.colorId === colorId);
        const availablePrices = colorVariants.filter(v => v.stock > 0);
        const prices = (availablePrices.length ? availablePrices : colorVariants).map(v => Number(v.price)).filter(Number.isFinite);
        const low = prices.length ? Math.min(...prices) : null;
        const high = prices.length ? Math.max(...prices) : null;
        $("product-price").textContent = variant ? money(variant.price) : low === null ? 'Price unavailable' : low === high ? money(low) : money(low) + ' – ' + money(high);
        if ($("price-help")) $("price-help").textContent = !variant && low !== high ? 'Select a size for the exact price.' : '';
        const custom = $("request-customization");
        if (custom) {
            const target = new URL('index.php', D.root);
            target.searchParams.set('page', 'design-request');
            target.searchParams.set('product', product.slug);
            if (variant?.stock > 0) target.searchParams.set('variant', variant.id);
            custom.href = target.href;
        }
        refreshQuantity();
    }
    async function chooseSize(id) {
        const version = ++selectionVersion;
        sizeId = id;
        variant = null;
        availability();
        let result;
        try { result = await D.getVariant(product.id, colorId, id); }
        catch { if (version === selectionVersion) $("selection-error").textContent = 'This selection could not be loaded. Please select your size again.'; return; }
        if (version !== selectionVersion) return;
        variant = result;
        $("selection-error").textContent = "";
        renderSizes();
        availability();
        $("sizes").querySelector('[aria-pressed="true"]')?.focus();
    }
    function renderSizes() {
        $("sizes").replaceChildren();
        const productSizeIds = new Set(product.variants.map((v) => v.sizeId));
        const visibleSizes = D.sizes.filter((size) => productSizeIds.has(size.id));
        visibleSizes.forEach((size) => {
            const v = product.variants.find(
                (v) => v.colorId === colorId && v.sizeId === size.id,
            );
            const b = el("button", "" + size.eu, "size-button");
            b.type = "button";
            b.disabled = !v?.stock;
            b.setAttribute("aria-pressed", String(sizeId === size.id));
            b.setAttribute(
                "aria-label",
                "" +
                    size.eu +
                    (b.disabled ? " \u00b7 unavailable in selected color" : ""),
            );
            b.title = b.disabled ? "Unavailable in this color" : "" + size.eu;
            b.addEventListener("click", () => chooseSize(size.id));
            $("sizes").append(b);
        });
    }
    function renderColors() {
        $("color-name").textContent =
            product.colors.find((c) => c.id === colorId)?.name ||
            "Select color";
        $("colors").replaceChildren();
        product.colors.forEach((c) => {
            const b = el("button", undefined, "swatch");
            b.type = "button";
            b.style.setProperty("--swatch", c.swatch);
            b.setAttribute("aria-label", c.name);
            b.setAttribute("aria-pressed", String(colorId === c.id));
            b.title = c.name;
            b.append(el("span"));
            b.addEventListener("click", () => {
                selectionVersion++;
                colorId = c.id;
                variant = product.variants.find(v => v.colorId === colorId && v.sizeId === sizeId && v.stock > 0) || null;
                sizeId = variant?.sizeId ?? null;
                $("quantity").value = 1;
                $("selection-error").textContent = "";
                $("cart-feedback").textContent = "";
                renderColors();
                gallery();
                renderSizes();
                availability();
                $("colors").querySelector('[aria-pressed="true"]')?.focus();
            });
            $("colors").append(b);
        });
    }
    $("qty-minus").addEventListener("click", () => {
        $("quantity").value = Number($("quantity").value) - 1;
        refreshQuantity();
    });
    $("qty-plus").addEventListener("click", () => {
        $("quantity").value = Number($("quantity").value) + 1;
        refreshQuantity();
    });
    $("quantity").addEventListener("change", refreshQuantity);
    $("guide-open").addEventListener("click", () =>
        openDialog($("size-guide")),
    );
    const productSizeIdsForGuide = new Set(product.variants.map((v) => v.sizeId));
    const guideSizes = productSizeIdsForGuide.size ? D.sizes.filter((s) => productSizeIdsForGuide.has(s.id)) : D.sizes;
    guideSizes.forEach((s) => {
        const tr = el("tr");
        const th = el("th", "" + s.eu);
        th.scope = "row";
        tr.append(th, el("td", s.footCm));
        $("guide-rows").append(tr);
    });
    async function validate() {
        const chosenColor = colorId,
            chosenSize = sizeId;
        if (!chosenColor || !chosenSize) {
            $("selection-error").textContent =
                "Choose your " +
                (!chosenColor ? "color and " : "") +
                "size before continuing.";
            $("sizes").querySelector("button:not(:disabled)")?.focus();
            return null;
        }
        const v = await D.getVariant(product.id, chosenColor, chosenSize);
        if (chosenColor !== colorId || chosenSize !== sizeId) return null;
        if (!v || v.stock < 1) {
            $("selection-error").textContent =
                "This combination is unavailable. Choose another size or color.";
            return null;
        }
        const qty = Number($("quantity").value);
        if (!Number.isInteger(qty) || qty < 1 || qty > v.stock) {
            $("selection-error").textContent =
                "Choose a whole quantity from 1 to " + v.stock + ".";
            refreshQuantity();
            return null;
        }
        $("selection-error").textContent = "";
        return {
            v,
            qty,
            color: product.colors.find((c) => c.id === chosenColor),
            size: chosenSize,
        };
    }
    $("add-cart").addEventListener("click", async () => {
        const selection = await validate();
        if (!selection) return;
        const { v, qty, color, size } = selection;
        const cart = readCart();
        const existing = cart.find((i) => i.variantId === v.id);
        const already = existing?.quantity || 0;
        if (already + qty > v.stock) {
            $("selection-error").textContent =
                "You already have " +
                already +
                " in your cart. Only " +
                v.stock +
                " pairs are available for this variant.";
            return;
        }
        if (existing) existing.quantity += qty;
        else
            cart.push({
                id: product.id,
                productId: product.id,
                variantId: v.id,
                sku: v.sku,
                name: product.name,
                category: product.category,
                color: color.name,
                colorId: color.id,
                size,
                price: v.price,
                stock: v.stock,
                quantity: qty,
                image:
                    product.images.find((i) => i.colorId === color.id)?.src ||
                    fallback,
                slug: product.slug,
            });
        if (!saveCart(cart)) {
            $("selection-error").textContent =
                "Your browser could not save the cart. Check storage settings and try again.";
            return;
        }
        $("cart-feedback").textContent =
            qty +
            " " +
            (qty === 1 ? "pair" : "pairs") +
            " added to your cart \u00b7 " +
            color.name +
            " / " +
            size;
        clearTimeout(feedbackTimer);
        feedbackTimer = setTimeout(() => {
            $("cart-feedback").textContent = "";
        }, 4500);
    });
    $("request-customization")?.addEventListener('click', async event => {
        event.preventDefault();
        const selection = await validate();
        if (!selection) return;
        const target = new URL('index.php', D.root);
        target.searchParams.set('page', 'design-request');
        target.searchParams.set('product', product.slug);
        target.searchParams.set('variant', selection.v.id);
        location.href = target.href;
    });
    $("buy-now").addEventListener("click", async () => {
        const selection = await validate();
        if (!selection) return;
        const checkout = new URL("views/customer/checkout.php", D.root);
        checkout.searchParams.set("variant", selection.v.id);
        checkout.searchParams.set("quantity", selection.qty);
        location.href = checkout.href;
    });
    function setupGallerySticky() {
        if (
            typeof window.matchMedia !== "function" ||
            typeof window.ResizeObserver !== "function"
        )
            return;
        const gallery = document.querySelector(".gallery");
        const header = document.querySelector(".site-header, .customer-header");
        const desktop = window.matchMedia("(min-width: 1024px)");
        let frame = null;
        const update = () => {
            frame = null;
            const top =
                Math.ceil(header?.getBoundingClientRect().height || 0) + 20;
            const height = window.visualViewport?.height || window.innerHeight;
            gallery.style.setProperty("--gallery-top", top + "px");
            gallery.classList.toggle(
                "is-sticky",
                desktop.matches &&
                    Math.ceil(gallery.getBoundingClientRect().height) <=
                        height - top - 20,
            );
        };
        const schedule = () => {
            if (frame === null) frame = window.requestAnimationFrame(update);
        };
        const observer = new window.ResizeObserver(schedule);
        observer.observe(gallery);
        if (header) observer.observe(header);
        window.addEventListener("resize", schedule, { passive: true });
        window.visualViewport?.addEventListener("resize", schedule, {
            passive: true,
        });
        document.fonts?.ready.then(schedule);
        update();
    }

    renderColors();
    gallery();
    renderSizes();
    availability();
    $("product-content").hidden = false;
    $("product-information").hidden = false;
    setupGallerySticky();
    const related = await D.getRelatedProducts(product.id);
    related.forEach((p) => {
        const maxStock = p.variants.reduce((highest, variant) => Math.max(highest, variant.stock), 0),
            inStock = maxStock > 0,
            stockStyle = maxStock === 0 ? "out" : maxStock <= 2 ? "low" : "in",
            card = el(
                "li",
                undefined,
                "product-card" +
                    (stockStyle === "out"
                        ? " is-sold-out"
                        : stockStyle === "low"
                          ? " is-low-stock"
                          : ""),
            );
        const a = el("a", undefined, "product-card__media");
        a.href = productUrl(p.slug);
        a.setAttribute("aria-label", "View " + p.name);
        if (p.badge) {
            a.append(el("span", p.badge, "badge"));
        }
        const img = el("img");
        img.width = 1200;
        img.height = 900;
        img.loading = "lazy";
        attachImage(
            img,
            p.cover || fallback,
            p.name + " \u00b7 " + p.category,
        );
        a.append(img);
        const content = el("div", undefined, "product-card__body"),
            meta = el("div", undefined, "product-card__meta"),
            stock = el(
                "span",
                undefined,
                "stock stock--" + stockStyle,
            );
        stock.append(
            el("i"),
            document.createTextNode({ in: "In stock", low: "Few left", out: "Sold out" }[stockStyle]),
        );
        meta.append(el("span", p.category), stock);
        const title = el("div", undefined, "product-card__title-row"),
            h = el("h3", undefined, "product-card__name"),
            link = el("a", p.name);
        link.href = productUrl(p.slug);
        h.append(link);
        const relPrices = p.variants.map((v) => Number(v.price)).filter(Number.isFinite);
        const relLow = relPrices.length ? Math.min(...relPrices) : p.price;
        const relHigh = relPrices.length ? Math.max(...relPrices) : p.price;
        const relPriceLabel = relHigh - relLow >= 0.005 ? money(relLow) + " \u2013 " + money(relHigh) : money(relLow);
        title.append(h, el("p", relPriceLabel, "product-card__price"));
        const actions = el("div", undefined, "product-card__actions"),
            order = el(
                "a",
                inStock ? "Order now" : "View details",
                inStock
                    ? "catalog-card-action"
                    : "catalog-card-action catalog-card-action--muted",
            );
        order.href = productUrl(p.slug);
        order.setAttribute(
            "aria-label",
            (inStock ? "Order " : "View details for ") + p.name,
        );
        actions.append(order);
        content.append(meta, title, actions);
        card.append(a, content);
        $("related-products").append(card);
    });
    $("related-section").hidden = related.length === 0;
})();
