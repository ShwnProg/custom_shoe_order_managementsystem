const test = require("node:test");
const assert = require("node:assert/strict");
const path = require("node:path");
const { randomBytes } = require("node:crypto");
const { execFileSync } = require("node:child_process");
const { startPhpServer, phpExecutable } = require("../tools/php-server.cjs");
const { chromium } = require(path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"));

const png = {
  name: "design.png",
  mimeType: "image/png",
  buffer: Buffer.from("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1+0AAAAASUVORK5CYII=", "base64"),
};
const password = "Veltra-test-password-47";
const orderPath = "/views/customer/orders.php";
const adminPath = "/views/admin/customization-requests.php";
const formPath = "/index.php?page=design-request";

test("custom requests, both studio templates and ready pairs complete their workflows with private data and verified transitions", { timeout: 300000 }, async () => {
  const database = "veltra_flow_test_" + randomBytes(5).toString("hex");
  const php = code => execFileSync(phpExecutable(), ["-r", code], {
    env: { ...process.env, VELTRA_TEST_DATABASE: database, VELTRA_TEST_PASSWORD: password },
    encoding: "utf8", stdio: ["ignore", "pipe", "pipe"], windowsHide: true,
  });
  let server;
  let browser;
  try {
    php(`
      require "autoload.php";
      $definition = $conn->query("SHOW CREATE TABLE users")->fetch(PDO::FETCH_NUM)[1];
      $database = getenv("VELTRA_TEST_DATABASE");
      $conn->exec("CREATE DATABASE " . $database . " CHARACTER SET utf8mb4");
      $conn->exec("USE " . $database);
      $conn->exec($definition);
      if ($conn->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch()) {
          $conn->exec("ALTER TABLE users DROP COLUMN role");
      }
      $conn->exec(file_get_contents("database/schema.sql"));
      $conn->exec(file_get_contents("database/migrations/012_custom_design_requests.sql"));
      $insert = $conn->prepare("INSERT INTO users (firstname, lastname, email, password, contact, birthdate)
          VALUES (?, 'Test', ?, ?, ?, '2000-01-01')");
      foreach (['customer', 'other', 'admin'] as $number => $account) {
          $insert->execute([$account, $account . '@example.test', password_hash(getenv("VELTRA_TEST_PASSWORD"), PASSWORD_DEFAULT), '0912345678' . $number]);
          if ($account === 'admin') {
              $conn->prepare("INSERT INTO custom_request_admins VALUES (?)")->execute([$conn->lastInsertId()]);
          }
      }
      $conn->exec(file_get_contents("database/migrations/013_user_roles.sql"));
      $conn->exec(file_get_contents("database/migrations/014_manage_catalog.sql"));
      $conn->exec(file_get_contents("database/migrations/015_ready_pair_orders.sql"));
      $conn->exec(file_get_contents("database/migrations/016_ready_pair_payment_methods.sql"));
      $conn->exec(file_get_contents("database/migrations/017_cart_checkout.sql"));
      $conn->exec(file_get_contents("database/migrations/018_studio_saved_designs.sql"));
      $conn->exec(file_get_contents("database/migrations/025_admin_security.sql"));
      $conn->exec(file_get_contents("database/migrations/023_product_deletion.sql"));
      $conn->exec(file_get_contents("database/migrations/024_variant_management.sql"));
      $roles = $conn->query("SELECT role FROM users ORDER BY user_id")->fetchAll(PDO::FETCH_COLUMN);
      if ($roles !== ['customer', 'customer', 'admin']) {
          throw new RuntimeException("User roles were not migrated correctly.");
      }
    `);
    server = await startPhpServer(process.cwd(), { env: { DB_NAME: database, READY_PAIR_DELIVERY_CENTAVOS: "12500" } });
    browser = await chromium.launch({ channel: "msedge", headless: true, args: ["--enable-unsafe-swiftshader"] });
    const errors = [];
    async function newPage(viewport) {
      const context = await browser.newContext({ viewport });
      await context.route("**/*", route => route.request().url().startsWith(server.url) ? route.continue() : route.abort());
      const page = await context.newPage();
      page.setDefaultTimeout(10000);
      page.on("pageerror", error => errors.push(error.message));
      return page;
    }
    const customer = await newPage({ width: 390, height: 844 });
    const admin = await newPage({ width: 1280, height: 800 });
    const other = await newPage({ width: 1024, height: 768 });

    const go = (page, route) => page.goto(server.url + route, { waitUntil: "domcontentloaded" });
    async function login(page, user, opened = false, destination) {
      if (!opened) await go(page, "/views/auth/login.php");
      await page.getByLabel("Email address").fill(user + "@example.test");
      await page.getByLabel("Password", { exact: true }).fill(password);
      await page.getByRole("button", { name: "Sign in", exact: true }).click();
      await page.waitForURL(destination ?? (user === "admin"
        ? "**/views/admin/customization-requests.php?view=dashboard"
        : /(?:[?&]draft=|\/views\/customer\/collection\.php)/));
    }
    const continueStep = page => page.getByRole("button", { name: "Continue", exact: true }).click();
    async function adminAction(label) {
      await admin.waitForLoadState("domcontentloaded");
      await admin.getByRole("button", { name: label, exact: true }).click();
      const confirmation = admin.locator(".admin-confirm");
      await confirmation.waitFor();
      const [response] = await Promise.all([
        admin.waitForResponse(response => response.url().endsWith("/controllers/custom_request.php") && response.request().method() === "POST"),
        confirmation.locator("[data-confirm-apply]").click(),
      ]);
      assert.equal(response.status(), 303);
      await admin.waitForLoadState("domcontentloaded");
    }
    async function quote(own) {
      await admin.getByLabel("Customization cost (PHP)").fill("1500.50");
      await admin.getByLabel("Delivery charges (PHP)").fill("100");
      await admin.getByLabel("Payment instructions").fill("Pay through the shop and share the reference.");
      if (own) await admin.getByLabel("Shipping or drop-off instructions").fill("Drop off the pair during shop hours.");
      await adminAction("Send Quote");
      await admin.getByText("Quote Ready", { exact: true }).waitFor();
    }
    async function submit(page, name = "Submit Design Request") {
      const contact = page.locator('[name="contact_name"]');
      if(await contact.count()) {await contact.fill('Customer Review');await page.locator('[name="contact_phone"]').fill('09123456789');await page.locator('[name="fulfillment"]').selectOption('delivery');await page.locator('[name="delivery_address"]').fill('Test delivery address');}
      await page.getByRole("button", { name, exact: true }).click();
    }

    await go(customer, "/index.php?page=shop");
    await customer.getByRole("link", { name: /Upload a Design Reference/i }).click();
    await customer.getByRole("heading", { name: "Choose your shoes" }).waitFor();
    const mobileOptions = await customer.locator(".request-choices label").evaluateAll(labels => labels.map(label => label.getBoundingClientRect().top));
    assert(mobileOptions[1] > mobileOptions[0], "shoe options stack on mobile");
    assert(await customer.evaluate(() => document.documentElement.scrollWidth <= innerWidth), "mobile layout fits viewport");
    await customer.getByText("Use My Own Shoes", { exact: true }).click();
    await continueStep(customer);
    await customer.getByRole("alert").getByText("Add your side photo.").waitFor();
    await customer.getByLabel("Side photo").setInputFiles(png);
    await customer.getByLabel("Top photo").setInputFiles(png);
    await continueStep(customer);
    await customer.getByLabel("Design reference").setInputFiles({ ...png, buffer: Buffer.from("not an image") });
    await customer.getByLabel("Design notes").fill("Blue sides and a white sole.");
    await continueStep(customer);
    await customer.getByRole("button", { name: "Edit shoes" }).click();
    assert.equal(await customer.locator(".request-upload-preview:visible").count(), 2);
    await continueStep(customer);
    await continueStep(customer);
    await submit(customer);
    await customer.getByRole("alert").getByText(/must be a JPG, PNG, or WebP/).waitFor();
    await customer.getByRole("button", { name: "Edit design" }).click();
    await customer.getByLabel("Design reference").setInputFiles(png);
    await continueStep(customer);
    await submit(customer);
    await customer.waitForURL(/login\.php\?request_draft=/);
    await login(customer, "customer", true);
    await customer.getByRole("heading", { name: "Review your request" }).waitFor();
    assert.equal(await customer.locator("[data-review] img").count(), 3);
    const submissionKey = await customer.locator('[name="submission_key"]').inputValue();
    const csrf = await customer.locator('.request-wizard [name="csrf_token"]').inputValue();
    await submit(customer);
    await customer.getByRole("heading", { name: "Design request submitted" }).waitFor();
    const repeat = await customer.request.post(server.url + "/controllers/custom_request.php", {
      form: { action: "submit", submission_key: submissionKey, csrf_token: csrf },
      headers: { Accept: "application/json" },
    });
    assert.equal((await repeat.json()).redirect, formPath + "&submitted=1");
    await customer.getByRole("link", { name: "View in My Orders" }).click();
    await customer.locator(".request-status").getByText("Under Review", { exact: true }).waitFor();
    const ownUrl = orderPath + "?request=1";
    const imageUrl = server.url + "/controllers/custom_request_image.php?request=1&kind=reference";
    assert.equal((await customer.request.get(imageUrl)).status(), 200);
    assert.deepEqual(await (await customer.request.get(imageUrl)).body(), png.buffer);

    await login(other, "other");
    assert.equal((await go(other, ownUrl)).status(), 404);
    assert.equal((await other.request.get(imageUrl)).status(), 404);
    assert.equal((await go(other, adminPath)).status(), 403);
    assert.equal((await go(other, adminPath + "?view=dashboard")).status(), 403);
    await go(other, orderPath);
    const otherCsrf = await other.locator('[name="csrf_token"]').first().inputValue();
    const unauthorized = await other.request.post(server.url + "/controllers/custom_request.php", {
      form: { area: "admin", action: "verify_payment", request: "1", version: "1", csrf_token: otherCsrf },
    });
    assert.equal(unauthorized.status(), 403);

    await login(admin, "admin");
    await admin.getByRole("heading", { name: "Dashboard", exact: true }).waitFor();
    await go(admin, adminPath + "?view=requests&status=review");
    await admin.getByLabel("Search requests").fill("VR-00001");
    await admin.getByRole("button", { name: "Apply", exact: true }).click();
    await admin.getByRole("link", { name: "VR-00001", exact: true }).click();
    const backToRequests = admin.getByRole("link", { name: "Back to Customization Requests" });
    const backUrl = new URL(await backToRequests.getAttribute("href"), server.url);
    assert.equal(backUrl.searchParams.get("status"), "review");
    assert.equal(backUrl.searchParams.get("q"), "VR-00001");
    assert.equal((await admin.request.get(imageUrl)).status(), 200);
    await admin.getByText("Request changes", { exact: true }).click();
    await admin.getByLabel("What should the customer change?").fill("Clarify which side needs the blue pattern.");
    await admin.getByRole("button", { name: "Request Changes", exact: true }).click();
    await admin.getByRole("button", { name: "Cancel", exact: true }).click();
    await admin.getByText("Under Review", { exact: true }).waitFor();
    await adminAction("Request Changes");
    assert.equal(new URL(admin.url()).searchParams.get("q"), "VR-00001");
    await go(customer, ownUrl);
    await customer.locator("[data-revision-feedback]").getByText("Clarify which side needs the blue pattern.", { exact: true }).waitFor();
    await customer.getByRole("link", { name: "Revise Request" }).click();
    await continueStep(customer);
    await customer.getByLabel("Design notes").fill("Use blue on both outer sides.");
    await continueStep(customer);
    await submit(customer, "Submit Revised Design");
    await customer.waitForURL(/orders\.php\?request=1$/);
    await go(admin, adminPath + "?request=1");
    await admin.getByText("Use blue on both outer sides.", { exact: true }).waitFor();
    await quote(true);
    await go(customer, ownUrl);
    assert.equal(await customer.getByText("Pay through the shop and share the reference.").count(), 0);
    await customer.getByRole("button", { name: "Accept Quote" }).click();
    await customer.getByText("Pay through the shop and share the reference.").waitFor();
    await customer.getByText("Drop off the pair during shop hours.").waitFor();
    await admin.getByRole("link", { name: "Payments", exact: true }).click();
    await admin.locator(".admin-queue-status").getByText("Awaiting verification", { exact: true }).waitFor();
    await admin.getByRole("link", { name: "View request VR-00001" }).click();
    await adminAction("Verify Payment");
    assert.equal(await admin.getByRole("button", { name: "Start Production" }).count(), 0);
    await adminAction("Mark Shoes Received");
    await admin.getByRole("link", { name: "Dashboard", exact: true }).click();
    await go(admin, adminPath + "?view=production&status=inspection");
    await admin.getByRole("link", { name: "View request VR-00001" }).click();
    await adminAction("Confirm Inspection");
    await adminAction("Start Production");
    await adminAction("Move to Quality Check");
    await go(admin, adminPath + "?view=fulfillment");
    await admin.getByRole("link", { name: "View request VR-00001" }).click();
    await admin.getByLabel("Tracking or pickup details").fill("Pick up at the shop.");
    await adminAction("Mark Shipped");
    await adminAction("Mark Completed");
    await go(customer, ownUrl);
    await customer.locator(".request-status").getByText("Completed", { exact: true }).waitFor();

    await go(customer, "/index.php?page=product&slug=form-one-low");
    await customer.getByRole("link", { name: "Customize This Pair" }).click();
    assert.equal(await customer.getByLabel("Shoe", { exact: true }).inputValue(), "form-one-low");
    await customer.getByLabel("Color and size").selectOption("10036");
    await continueStep(customer);
    await customer.getByLabel("Design reference").setInputFiles(png);
    await continueStep(customer);
    await submit(customer);
    await customer.getByRole("heading", { name: "Design request submitted" }).waitFor();
    const catalogUrl = orderPath + "?request=2";
    await go(admin, adminPath + "?request=2");
    await quote(false);
    await go(customer, catalogUrl);
    await customer.getByText("₱9,800.50", { exact: true }).waitFor();
    await customer.getByRole("button", { name: "Accept Quote" }).click();
    await customer.getByText("Pay through the shop and share the reference.").waitFor();
    await go(admin, adminPath + "?request=2");
    await adminAction("Verify Payment");
    await adminAction("Start Production");
    await adminAction("Move to Quality Check");
    await adminAction("Mark Shipped");
    await adminAction("Mark Completed");
    await go(customer, catalogUrl);
    await customer.locator(".request-status").getByText("Completed", { exact: true }).waitFor();
    await customer.locator(".request-history summary").click();await customer.getByText("Shipped", { exact: true }).waitFor();

    const stock = php('require "autoload.php"; $conn->exec("USE " . getenv("VELTRA_TEST_DATABASE")); echo $conn->query("SELECT stock_quantity FROM product_variants WHERE id = 10036")->fetchColumn();');
    assert.equal(stock, "2");

    await go(customer, formPath);
    await customer.getByRole("link", { name: "Design in 3D" }).click();
    await customer.locator("#studio-viewer canvas").waitFor();
    await admin.setViewportSize({ width: 390, height: 844 });
    const openNav = admin.getByRole("button", { name: "Open navigation" });
    await openNav.click();
    await admin.getByRole("button", { name: "Close navigation" }).waitFor();
    await admin.keyboard.press("Escape");
    assert.equal(await openNav.getAttribute("aria-expanded"), "false");
    assert(await openNav.evaluate(button => button === document.activeElement));
    await openNav.click();
    await admin.getByRole("link", { name: "Payments", exact: true }).click();
    await admin.getByRole("heading", { name: /No payments awaiting review|No matching requests/ }).waitFor();
    assert(await admin.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    await admin.locator(".admin-account summary").click();
    await admin.getByRole("button", { name: "Sign Out", exact: true }).click();
    await admin.waitForURL("**/views/auth/login.php");
    await go(admin, adminPath + "?view=fulfillment&status=completed");
    await login(admin, "admin", true, "**/views/admin/customization-requests.php?view=fulfillment&status=completed");
    assert.equal(await admin.locator(".admin-queue-row").count(), 2);

    const productsPath = adminPath + "?view=products";
    assert.equal((await go(other, productsPath)).status(), 403);
    await go(admin, productsPath);
    await admin.getByRole("link", { name: "Add Product" }).click();
    await admin.getByLabel("Product name").fill("Workshop Low");
    await admin.getByLabel("Price (PHP)").fill("3200.50");
    await admin.getByLabel("Description").fill("A new workshop style.");
    await admin.getByLabel("Shop badge").fill("New");
    await admin.getByLabel("Color name").fill("Pebble");
    await admin.getByLabel("Cover photo").setInputFiles(png);
    await admin.getByRole("button", { name: "Create Product" }).click();
    await admin.getByRole("status").getByText(/Product created/).waitFor();
    const productId = new URL(admin.url()).searchParams.get("product");
    const coverUrl = server.url + "/controllers/product_cover.php?id=" + productId;
    assert.equal((await other.request.get(coverUrl)).status(), 404);
    await go(other, "/index.php?page=shop");
    assert.equal(await other.getByRole("heading", { name: "Workshop Low" }).count(), 0);
    assert.equal(await other.locator(".product-card").count(), 3);

    await admin.getByLabel("Publish in Shop").check();
    await admin.getByLabel("EU 36, Pebble").fill("5");
    await admin.getByRole("button", { name: "Save Product" }).click();
    await admin.getByRole("status").getByText("Product saved.").waitFor();
    await go(other, "/index.php?page=shop");
    const card = other.locator(".product-card").filter({ hasText: "Workshop Low" });
    await card.getByText("In stock", { exact: true }).waitFor();
    assert.match(await card.innerText(), /3,200\.50/);
    assert.deepEqual(await (await other.request.get(coverUrl)).body(), png.buffer);
    const newProduct = await card.getByRole("link", { name: "Workshop Low", exact: true }).getAttribute("href");
    await go(other, "/views/customer/collection.php");
    await other.getByRole("heading", { name: "Workshop Low" }).waitFor();
    await go(other, newProduct);
    await other.getByRole("heading", { name: "Workshop Low", exact: true }).waitFor();
    await other.getByRole("button", { name: "36", exact: true }).click();
    await other.getByText(/5 pairs available/).waitFor();
    await other.getByRole("link", { name: "Customize This Pair" }).click();
    assert.equal((await other.getByLabel("Shoe", { exact: true }).inputValue()), "workshop-low-" + productId);

    await admin.getByLabel("Publish in Shop").uncheck();
    await admin.getByRole("button", { name: "Save Product" }).click();
    await admin.getByRole("status").getByText("Product saved.").waitFor();
    await go(other, newProduct);
    await other.getByRole("heading", { name: "Pair not found." }).waitFor();
    assert.equal((await other.request.get(coverUrl)).status(), 404);

    const buyer = await newPage({ width: 390, height: 844 });
    await go(buyer, "/index.php?page=product&slug=form-one-low");
    await buyer.getByRole("button", { name: "36", exact: true }).click();
    await buyer.getByRole("button", { name: "Buy Now" }).click();
    await buyer.waitForURL("**/views/auth/login.php");
    await login(buyer, "customer", true, "**/views/customer/checkout.php?variant=10036&quantity=1");
    await buyer.getByRole("heading", { name: "Checkout", exact: true }).waitFor();
    assert(await buyer.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    const cod = buyer.getByRole("radio", { name: /Cash on Delivery/ });
    assert(await cod.isDisabled());
    await buyer.getByLabel("Contact number").fill("09123456789");
    await buyer.getByLabel("Fulfillment method").selectOption("delivery");
    await buyer.getByLabel("Delivery address").fill("12 Sample Street");
    await buyer.getByRole("radio", { name: /^GCash/ }).check();
    assert.match(await buyer.locator("[data-ready-total]").innerText(), /8,325\.00/);
    const checkoutForm = buyer.locator("[data-ready-checkout]");
    const checkoutData = await checkoutForm.evaluate(form => Object.fromEntries(new FormData(form)));
    const checkoutPath = new URL(buyer.url()).pathname + new URL(buyer.url()).search;
    for (const overrides of [
      { payment_method: "bank" },
      { fulfillment: "pickup", payment_method: "cod" },
    ]) {
      const invalid = await buyer.request.post(server.url + checkoutPath, { form: { ...checkoutData, ...overrides } });
      assert.equal(invalid.status(), 422);
    }
    const altered = await buyer.request.post(server.url + checkoutPath, {
      form: { ...checkoutData, unit_centavos: "1" },
    });
    assert.equal(altered.status(), 422);
    await buyer.getByRole("button", { name: "Place order", exact: true }).click();
    await buyer.waitForURL("**/views/customer/orders.php?ready=1");
    await buyer.getByRole("heading", { name: "VP-00001" }).waitFor();
    await buyer.getByRole("heading", { name: "Awaiting Payment", exact: true }).waitFor();
    await buyer.getByText("GCash", { exact: true }).waitFor();
    await buyer.reload();
    await buyer.getByText("12 Sample Street").waitFor();
    const duplicate = await buyer.request.post(server.url + checkoutPath, { form: checkoutData, maxRedirects: 0 });
    assert.equal(duplicate.status(), 303);
    assert.equal(duplicate.headers().location, orderPath + "?ready=1");
    await buyer.getByRole("link", { name: "Back to My Orders" }).click();
    assert.equal(await buyer.locator(".flow-order").filter({hasText:"VP-00001"}).count(), 1);
    assert.equal((await go(other, orderPath + "?ready=1")).status(), 404);

    const cancelUrl = server.url + "/controllers/cancel_ready_order.php";
    assert.equal((await buyer.request.get(cancelUrl)).status(), 405);
    assert.equal((await buyer.request.post(cancelUrl, { form: { order_id: "1", csrf_token: "invalid" } })).status(), 403);
    await go(other, orderPath);
    const otherToken = await other.locator('[name="csrf_token"]').first().inputValue();
    assert.equal((await other.request.post(cancelUrl, { form: { order_id: "1", csrf_token: otherToken } })).status(), 404);
    await go(buyer, orderPath + "?ready=1");
    buyer.once("dialog", dialog => dialog.accept());
    await buyer.getByRole("button", { name: "Cancel order", exact: true }).click();
    await buyer.getByRole("heading", { name: "Cancelled", exact: true }).waitFor();

    await go(buyer, checkoutPath);
    await buyer.getByLabel("Contact number").fill("09123456789");
    await buyer.getByRole("radio", { name: /^GCash/ }).check();
    await buyer.getByRole("button", { name: "Place order", exact: true }).click();
    await buyer.waitForURL("**/views/customer/orders.php?ready=2");
    await buyer.getByText("GCash", { exact: true }).waitFor();
    php(`
      require "autoload.php";
      $conn->exec("USE " . getenv("VELTRA_TEST_DATABASE"));
      $conn->exec("UPDATE ready_pair_orders SET status = 'paid' WHERE id = 2");
    `);
    await buyer.reload();
    await buyer.getByRole("heading", { name: "Awaiting Confirmation", exact: true }).waitFor();
    assert.equal(await buyer.getByRole("button", { name: "Cancel order", exact: true }).count(), 0);
    const buyerToken = await buyer.locator('[name="csrf_token"]').first().inputValue();
    const paidCancel = await buyer.request.post(cancelUrl, { form: { order_id: "2", csrf_token: buyerToken }, maxRedirects: 0 });
    assert.equal(paidCancel.status(), 303);
    await buyer.reload();
    await buyer.getByText("This order can no longer be cancelled online.").waitFor();
    await buyer.getByRole("heading", { name: "Awaiting Confirmation", exact: true }).waitFor();

    const currentStock = () => Number(php('require "autoload.php"; $conn->exec("USE " . getenv("VELTRA_TEST_DATABASE")); echo $conn->query("SELECT stock_quantity FROM product_variants WHERE id = 10036")->fetchColumn();'));
    const stockBeforeCod = currentStock();
    await go(buyer, checkoutPath);
    await buyer.getByLabel("Contact number").fill("09123456789");
    await buyer.getByLabel("Fulfillment method").selectOption("delivery");
    await cod.check();
    await buyer.getByLabel("Delivery address").fill("12 Sample Street");
    const codData = await checkoutForm.evaluate(form => Object.fromEntries(new FormData(form)));
    await buyer.getByRole("button", { name: "Place order", exact: true }).click();
    await buyer.waitForURL("**/views/customer/orders.php?ready=3");
    await buyer.getByRole("heading", { name: "Awaiting Confirmation", exact: true }).waitFor();
    assert.equal(currentStock(), stockBeforeCod - 1);
    const repeatedCod = await buyer.request.post(server.url + checkoutPath, { form: codData, maxRedirects: 0 });
    assert.equal(repeatedCod.headers().location, orderPath + "?ready=3");
    assert.equal(currentStock(), stockBeforeCod - 1);
    buyer.once("dialog", dialog => dialog.accept());
    await buyer.getByRole("button", { name: "Cancel order", exact: true }).click();
    await buyer.getByRole("heading", { name: "Cancelled", exact: true }).waitFor();
    assert.equal(currentStock(), stockBeforeCod);
    assert.equal((await buyer.request.post(cancelUrl, { form: { order_id: "3", csrf_token: buyerToken }, maxRedirects: 0 })).status(), 303);
    assert.equal(currentStock(), stockBeforeCod);

    await require('./studio-order-flow.cjs')({buyer, other, admin, go, server, php, adminAction, quote});

    php(`
      require "autoload.php";
      $conn->exec("USE " . getenv("VELTRA_TEST_DATABASE"));
      $conn->exec("UPDATE users SET role = 'customer' WHERE email = 'admin@example.test'");
    `);
    assert.equal((await go(admin, adminPath)).status(), 403);
    assert.equal((await admin.request.get(imageUrl)).status(), 404);
    assert.deepEqual(errors, []);
  } finally {
    await browser?.close();
    await server?.close();
    php('require "autoload.php"; $database = getenv("VELTRA_TEST_DATABASE"); if (!preg_match("/^veltra_flow_test_[a-f0-9]{10}$/D", $database)) exit(1); $conn->exec("DROP DATABASE IF EXISTS " . $database);');
  }
});

