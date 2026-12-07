const test = require("node:test");
const assert = require("node:assert/strict");
const path = require("node:path");
const { pathToFileURL } = require("node:url");
const { randomBytes } = require("node:crypto");
const { fixture } = require("./helpers/fixture.cjs");

test("3D template stock integrates across Templates, Inventory, Movement History, and Customer orders", { timeout: 180000 }, async () => {
  const f = await fixture();
  try {
    f.php("$conn->exec(\"UPDATE users SET role='staff' WHERE user_id=3\");");
    const admin = f.client(), staff = f.client(), customer = f.client();
    for (const [c, r] of [[admin, "admin"], [staff, "other"], [customer, "customer"]]) {
      await f.login(c, r);
    }

    const stockOf = (tpl, size) => Number(f.php(`echo (int)$conn->query("SELECT stock_quantity FROM template_size_stock WHERE template_id=${tpl} AND eu_size=${size}")->fetchColumn();`));
    assert.equal(stockOf(101, 40), 10);
    assert.equal(stockOf(101, 45), 0);

    // 1. Admin Templates page renders live stock and allows Stock In / Stock Out with idempotency
    const tplPage = await (await admin("/views/admin/customization-requests.php?view=templates&template_id=101")).text();
    assert(tplPage.includes("Stock by size"));
    assert(tplPage.includes("90 pairs in stock"));
    assert(tplPage.includes('data-template-stock-open'));
    const adminCsrf = f.token(tplPage);

    const key1 = randomBytes(16).toString("hex");
    const addSize45 = () => admin("/controllers/admin_operations.php", {
      method: "POST",
      body: new URLSearchParams({
        csrf_token: adminCsrf,
        action: "template_stock_move",
        template_id: "101",
        eu_size: "45",
        direction: "in",
        expected_stock: "0",
        quantity: "4",
        reason: "New size 45 blank delivery",
        submission_key: key1,
      }),
    });
    let res = await addSize45();
    assert.equal(res.status, 303);
    assert.equal(stockOf(101, 45), 4);
    // Duplicate submission is idempotent
    res = await addSize45();
    assert.equal(res.status, 303);
    assert.equal(stockOf(101, 45), 4);

    // Customer cannot call template_stock_move
    const custToken = f.token(await (await customer("/views/customer/profile.php")).text());
    res = await customer("/controllers/admin_operations.php", {
      method: "POST",
      body: new URLSearchParams({
        csrf_token: custToken,
        action: "template_stock_move",
        template_id: "101",
        eu_size: "45",
        direction: "in",
        expected_stock: "4",
        quantity: "1",
        reason: "Unauthorized attempt",
        submission_key: randomBytes(16).toString("hex"),
      }),
    });
    assert.equal(res.status, 403);
    assert.equal(stockOf(101, 45), 4);

    // 2. Staff & Admin see 3D Templates under Inventory submenu, adjust stock, and see scoped Movement History
    const staffInvPage = await (await staff("/views/staff/workspace.php?view=template_inventory")).text();
    assert(staffInvPage.includes("3D Templates Inventory"));
    assert(staffInvPage.includes("Blank pairs available"));
    assert(staffInvPage.includes("Low-Top Sneaker"));
    assert(staffInvPage.includes("High-Top Sneaker"));
    assert(!staffInvPage.includes("inventory-source-pills"));
    assert(!staffInvPage.includes("data-inventory-product="));
    const staffCsrf = f.token(staffInvPage);

    res = await staff("/views/staff/workspace.php?view=template_inventory", {
      method: "POST",
      body: new URLSearchParams({
        csrf_token: staffCsrf,
        item_type: "template",
        template_id: "101",
        eu_size: "45",
        direction: "out",
        expected_stock: "4",
        quantity: "1",
        reason: "Quality sample removed",
        submission_key: randomBytes(16).toString("hex"),
      }),
    });
    assert.equal(res.status, 303);
    assert(res.headers.get("location").includes("view=template_inventory"));
    assert.equal(stockOf(101, 45), 3);

    // Ready-to-wear Inventory stays cleanly scoped to ready-to-wear shoes
    const readyInvHtml = await (await admin("/views/admin/customization-requests.php?view=inventory")).text();
    assert(readyInvHtml.includes("Ready-to-wear Inventory"));
    assert(readyInvHtml.includes('id="admin-submenu-inventory"'));
    assert(!readyInvHtml.includes("data-inventory-template="));

    // Template Movement History shows both template stock-in and stock-out
    const histHtml = await (await admin("/views/admin/customization-requests.php?view=template_inventory&tab=history")).text();
    assert(histHtml.includes("New size 45 blank delivery"));
    assert(histHtml.includes("Quality sample removed"));
    assert(histHtml.includes("3D Template"));

    // 3. Customer Studio Catalog API reflects live stock immediately (Size 45 now enabled with stock=3)
    const catalogJson = await (await customer("/controllers/studio_catalog.php")).json();
    const lowTop = catalogJson.templates.find((t) => t.id === 101);
    assert.equal(lowTop.stockTracked, true);
    assert.equal(lowTop.inStock, true);
    assert.equal(lowTop.totalStock, 93);
    const size45 = lowTop.sizes.find((s) => s.value === 45);
    assert.equal(size45.enabled, true);
    assert.equal(size45.stock, 3);

    // 4. Customer placing a 3D order deducts stock; ordering above stock is rejected; cancelling restocks
    const { defaultDesign } = await import(pathToFileURL(path.resolve("src/js/studio/state.js")));
    const preview = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1+0AAAAASUVORK5CYII=";
    const details = { contact_name: "Template Buyer", contact_phone: "09123456789", fulfillment: "delivery", delivery_address: "123 Studio St" };

    // Ordering 4 pairs of Size 45 (only 3 in stock) must be rejected at stage
    const tooMany = defaultDesign(101);
    tooMany.size = 45;
    tooMany.quantity = 4;
    res = await customer("/controllers/studio_request.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ ...details, config: tooMany, preview, submission_key: randomBytes(16).toString("hex"), csrf_token: custToken }),
    });
    assert.equal(res.status, 422);
    assert.match((await res.json()).message, /Only 3 pairs/);

    // Ordering 2 pairs of Size 45 succeeds and deducts 3 -> 1
    const valid = defaultDesign(101);
    valid.size = 45;
    valid.quantity = 2;
    const subKey = randomBytes(16).toString("hex");
    res = await customer("/controllers/studio_request.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ ...details, config: valid, preview, submission_key: subKey, csrf_token: custToken }),
    });
    assert.equal(res.status, 200);
    const checkoutHtml = await (await customer("/views/customer/checkout.php?cart=1")).text();
    const checkoutKey = checkoutHtml.match(/name="checkout_key" value="([^"]+)"/)[1];
    const price = checkoutHtml.match(/name="design_prices\[[^\]]+\]" value="(\d+)"/)[1];
    const placeOrder = () => customer("/views/customer/checkout.php?cart=1", {
      method: "POST",
      body: new URLSearchParams({
        ...details,
        csrf_token: custToken,
        checkout_key: checkoutKey,
        delivery_centavos: "12500",
        payment_method: "cod",
        [`design_prices[${subKey}]`]: price,
      }),
    });
    res = await placeOrder();
    assert.equal(res.status, 303);
    const orderId = Number(new URL(res.headers.get("location"), f.server.url).searchParams.get("request"));
    assert(orderId > 0);
    assert.equal(stockOf(101, 45), 1, "Placing 3D order deducts template size stock");
    const retriedOrder = await placeOrder();
    assert.equal(retriedOrder.status, 303);
    assert.equal(retriedOrder.headers.get("location"), res.headers.get("location"));
    assert.equal(stockOf(101, 45), 1, "Retrying the same checkout does not reserve stock twice");

    // Cancelling the order before production automatically restocks 1 -> 3
    f.php(`$ops=new AdminOperations($conn);$w=$ops->work('request',$ops->order('request',${orderId}));$ops->act('request',${orderId},1,true,'cancel',['work_version'=>(string)$w['version'],'reason'=>'Customer requested cancel']);`);
    assert.equal(stockOf(101, 45), 3, "Cancelling reserved 3D order restores template size stock");

    const orderMovements = Number(f.php(`echo $conn->query("SELECT COUNT(*) FROM template_inventory_movements WHERE template_id=101 AND eu_size=45 AND source='order' AND order_id=${orderId}")->fetchColumn();`));
    assert.equal(orderMovements, 2, "Both reservation and cancellation release are logged in movement history");
  } finally {
    await f.close();
  }
});
