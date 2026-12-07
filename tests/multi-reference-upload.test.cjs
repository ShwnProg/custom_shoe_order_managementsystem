const test = require("node:test");
const assert = require("node:assert/strict");
const zlib = require("node:zlib");
const { chromium } = require("playwright");
const { fixture } = require("./helpers/fixture.cjs");

function makePng(r, g, b, width = 32, height = 24) {
  const crcTable = new Uint32Array(256);
  for (let n = 0; n < 256; n++) {
    let c = n;
    for (let k = 0; k < 8; k++) c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
    crcTable[n] = c >>> 0;
  }
  const crc32 = buf => {
    let c = 0xffffffff;
    for (let i = 0; i < buf.length; i++) c = crcTable[(c ^ buf[i]) & 0xff] ^ (c >>> 8);
    return (c ^ 0xffffffff) >>> 0;
  };
  const chunk = (type, data) => {
    const len = Buffer.alloc(4);
    len.writeUInt32BE(data.length, 0);
    const kind = Buffer.from(type, "ascii");
    const crc = Buffer.alloc(4);
    crc.writeUInt32BE(crc32(Buffer.concat([kind, data])), 0);
    return Buffer.concat([len, kind, data, crc]);
  };
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(width, 0);
  ihdr.writeUInt32BE(height, 4);
  ihdr[8] = 8;
  ihdr[9] = 2;
  const rows = [];
  for (let y = 0; y < height; y++) {
    const row = Buffer.alloc(1 + width * 3);
    row[0] = 0;
    for (let x = 0; x < width; x++) {
      row[1 + x * 3] = r;
      row[2 + x * 3] = g;
      row[3 + x * 3] = b;
    }
    rows.push(row);
  }
  return Buffer.concat([
    Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]),
    chunk("IHDR", ihdr),
    chunk("IDAT", zlib.deflateSync(Buffer.concat(rows))),
    chunk("IEND", Buffer.alloc(0)),
  ]);
}

const imgA = { name: "front-angle.png", mimeType: "image/png", buffer: makePng(220, 60, 60) };
const imgB = { name: "side-pattern.png", mimeType: "image/png", buffer: makePng(45, 110, 215) };
const imgC = { name: "heel-detail.png", mimeType: "image/png", buffer: makePng(40, 165, 95) };
const imgD = { name: "sole-sketch.png", mimeType: "image/png", buffer: makePng(210, 165, 45) };

test("multi-reference design uploads preview, reorder, survive drafts, enforce privacy, and revise cleanly", { timeout: 180000 }, async () => {
  const env = await fixture();
  let browser;
  try {
    browser = await chromium.launch({ channel: "msedge", headless: true, args: ["--enable-unsafe-swiftshader"] });
    const errors = [];
    async function newPage(viewport = { width: 1280, height: 900 }) {
      const context = await browser.newContext({ viewport });
      await context.route("**/*", route => route.request().url().startsWith(env.server.url) ? route.continue() : route.abort());
      const page = await context.newPage();
      page.setDefaultTimeout(12000);
      page.on("pageerror", error => errors.push(error.message));
      return page;
    }
    const customer = await newPage({ width: 1280, height: 900 });
    const admin = await newPage({ width: 1280, height: 900 });
    const other = await newPage({ width: 1024, height: 768 });
    const go = (page, route) => page.goto(env.server.url + route, { waitUntil: "domcontentloaded" });

    async function login(page, role, opened = false) {
      if (!opened) await go(page, "/views/auth/login.php");
      await page.getByLabel("Email address").fill(role + "@example.test");
      await page.getByLabel("Password", { exact: true }).fill(env.password);
      await page.getByRole("button", { name: "Sign in", exact: true }).click();
      await page.waitForURL(role === "admin"
        ? "**/views/admin/customization-requests.php?view=dashboard"
        : /(?:[?&]draft=|\/views\/customer\/collection\.php)/);
    }

    // 1. Guest picks a VELTRA shoe and advances to Step 2
    await go(customer, "/index.php?page=design-request");
    await customer.locator("[data-shoe-choice]").first().click({ force: true });
    await customer.locator("[data-color-choices] input").first().click({ force: true });
    await customer.locator("[data-size-choices] input").first().click({ force: true });
    await customer.getByRole("button", { name: "Continue", exact: true }).click();
    await customer.getByRole("heading", { name: "Share your inspiration" }).waitFor();

    // 2. Upload 3 reference images at once and verify instant previews
    assert.equal(await customer.locator("[data-reference-count]").textContent(), "0 / 5");
    await customer.getByLabel("Design reference").setInputFiles([imgA, imgB, imgC]);
    assert.equal(await customer.locator("[data-reference-count]").textContent(), "3 / 5");
    assert.equal(await customer.locator(".ref-card").count(), 3);
    const previewDims = await customer.locator(".ref-card img").evaluateAll(imgs => imgs.map(img => img.naturalWidth));
    assert.deepEqual(previewDims, [32, 32, 32], "all 3 preview thumbnails decoded and displayed");

    // 3. Incrementally add a 4th image using "+ Add more" button
    const [chooser] = await Promise.all([
      customer.waitForEvent("filechooser"),
      customer.locator("[data-reference-add]").click(),
    ]);
    await chooser.setFiles([imgD]);
    assert.equal(await customer.locator("[data-reference-count]").textContent(), "4 / 5");
    assert.equal(await customer.locator(".ref-card").count(), 4);

    // 4. Remove image #3 (heel-detail.png) and promote image #2 (side-pattern.png) to Primary
    await customer.getByRole("button", { name: "Remove heel-detail.png" }).click();
    assert.equal(await customer.locator("[data-reference-count]").textContent(), "3 / 5");
    // Remaining order: [imgA, imgB, imgD] -> promote imgB (index 1) to Primary -> [imgB, imgA, imgD]
    await customer.locator(".ref-card").nth(1).locator(".ref-card-promote").click();
    const cardNames = await customer.locator(".ref-card-name").allTextContents();
    assert.deepEqual(cardNames, ["side-pattern.png", "front-angle.png", "sole-sketch.png"]);

    // 5. Open and close lightbox preview
    const uploadedPreview = customer.locator(".ref-card-zoom").first();
    await uploadedPreview.click();
    await customer.locator(".image-preview-dialog[open] img:visible").waitFor();
    await customer.getByRole("button", { name: "Close image preview" }).click();
    assert(await uploadedPreview.evaluate(node => document.activeElement === node));

    // 6. Advance to Step 3 Review and verify all 3 reference images appear
    await customer.getByLabel("Design notes").fill("Match the blue side panels with gold sole accent.");
    await customer.getByRole("button", { name: "Continue", exact: true }).click();
    await customer.getByRole("heading", { name: "Review your request" }).waitFor();
    assert.equal(await customer.locator(".request-review-thumb").count(), 3);

    // 7. Submit as guest -> login -> verify all 3 images survive draft recovery
    await customer.locator('[name="contact_name"]').fill("Multi Ref Tester");
    await customer.locator('[name="contact_phone"]').fill("09123456789");
    await customer.locator('[name="delivery_address"]').fill("42 Studio Lane, Makati");
    await customer.getByRole("button", { name: "Submit Design Request", exact: true }).click();
    await customer.waitForURL(/login\.php\?request_draft=/);
    await login(customer, "customer", true);
    await customer.getByRole("heading", { name: "Review your request" }).waitFor();
    assert.equal(await customer.locator(".request-review-thumb").count(), 3);

    // 8. Final submit
    await customer.getByRole("button", { name: "Submit Design Request", exact: true }).click();
    await customer.getByRole("heading", { name: "Design request submitted" }).waitFor();
    const requestId = Number(new URL(customer.url()).searchParams.get("submitted"));
    assert(requestId > 0);

    // 9. Verify exact DB order and byte-for-byte content via image endpoint
    const expectedOrder = [
      ["reference", imgB.buffer],
      ["reference_2", imgA.buffer],
      ["reference_3", imgD.buffer],
    ];
    for (const [kind, expectedBuf] of expectedOrder) {
      const url = `${env.server.url}/controllers/custom_request_image.php?request=${requestId}&kind=${kind}`;
      const res = await customer.request.get(url);
      assert.equal(res.status(), 200, `owner can access ${kind}`);
      assert.deepEqual(await res.body(), expectedBuf, `${kind} bytes match promoted order`);
    }

    // 10. Verify privacy: other customer gets 404 on every reference image
    await login(other, "other");
    for (const [kind] of expectedOrder) {
      const url = `${env.server.url}/controllers/custom_request_image.php?request=${requestId}&kind=${kind}`;
      assert.equal((await other.request.get(url)).status(), 404, `other user blocked from ${kind}`);
    }

    // 11. Verify Customer My Orders detail displays all 3 images with friendly labels
    await go(customer, `/views/customer/orders.php?request=${requestId}`);
    await customer.getByText("Submitted images (3)", { exact: true }).waitFor();
    assert.equal(await customer.locator(".request-review-images img").count(), 3);
    const customerLabels = await customer.locator(".customer-design-thumb-label").allTextContents();
    assert.deepEqual(customerLabels, ["Design reference 1", "Design reference 2", "Design reference 3"]);
    const originalViewport = customer.viewportSize();
    await customer.setViewportSize({ width: 390, height: 560 });
    const orderPage = customer.url();
    const orderPhoto = customer.locator(".request-review-images a").first();
    await orderPhoto.focus();
    await customer.keyboard.press("Enter");
    const mobilePreview = customer.locator(".image-preview-dialog[open]");
    await mobilePreview.locator("img:visible").waitFor();
    assert.equal(customer.url(), orderPage);
    const closeButton = mobilePreview.getByRole("button", { name: "Close image preview" });
    const closeBounds = await closeButton.boundingBox();
    assert(closeBounds.x >= 0 && closeBounds.x + closeBounds.width <= 390);
    assert(closeBounds.y >= 0 && closeBounds.y + closeBounds.height <= 560);
    await customer.keyboard.press("Escape");
    await mobilePreview.waitFor({ state: "hidden" });
    assert(await orderPhoto.evaluate(node => document.activeElement === node));
    await customer.setViewportSize(originalViewport);

    // 12. Verify Admin Order Detail displays all 3 images & requests a revision
    await login(admin, "admin");
    await go(admin, `/views/admin/customization-requests.php?request=${requestId}`);
    assert.equal(await admin.locator(".request-review-images img").count(), 3);
    const adminLabels = await admin.locator(".request-review-images a span").allTextContents();
    assert.deepEqual(adminLabels, ["Design reference 1", "Design reference 2", "Design reference 3"]);
    const adminPhoto = admin.locator(".request-review-images a").first();
    await adminPhoto.click();
    const adminPreview = admin.locator(".image-preview-dialog[open]");
    await adminPreview.locator("img:visible").waitFor();
    const previewBounds = await adminPreview.boundingBox();
    await admin.mouse.click(previewBounds.x / 2, previewBounds.y + 10);
    await adminPreview.waitFor({ state: "hidden" });
    assert(await adminPhoto.evaluate(node => document.activeElement === node));

    await admin.getByText("Request changes", { exact: true }).click();
    await admin.getByLabel("What should the customer change?").fill("Please swap the cover image and add a heel view.");
    await admin.getByRole("button", { name: "Request Changes", exact: true }).click();
    const confirm = admin.locator(".admin-confirm");
    await confirm.waitFor();
    await Promise.all([
      admin.waitForResponse(r => r.url().endsWith("/controllers/custom_request.php") && r.request().method() === "POST"),
      confirm.locator("[data-confirm-apply]").click(),
    ]);

    // 13. Customer revises: removes saved #1 (imgB), keeps #2 & #3 (imgA, imgD), adds imgC
    await go(customer, `/index.php?page=design-request&revise=${requestId}`);
    await customer.getByRole("button", { name: "Continue", exact: true }).click();
    assert.equal(await customer.locator("[data-reference-count]").textContent(), "3 / 5");
    await customer.getByRole("button", { name: "Remove Design reference 1" }).click();
    assert.equal(await customer.locator("[data-reference-count]").textContent(), "2 / 5");
    const [revChooser] = await Promise.all([
      customer.waitForEvent("filechooser"),
      customer.locator("[data-reference-add]").click(),
    ]);
    await revChooser.setFiles([imgC]);
    assert.equal(await customer.locator("[data-reference-count]").textContent(), "3 / 5");
    await customer.getByRole("button", { name: "Continue", exact: true }).click();
    await customer.getByRole("button", { name: "Submit Revised Design", exact: true }).click();
    await customer.waitForURL(new RegExp(`orders\\.php\\?request=${requestId}$`));

    // Verify imgA promoted cleanly into primary 'reference', imgD -> 'reference_2', imgC -> 'reference_3'
    const revisedOrder = [
      ["reference", imgA.buffer],
      ["reference_2", imgD.buffer],
      ["reference_3", imgC.buffer],
    ];
    for (const [kind, expectedBuf] of revisedOrder) {
      const url = `${env.server.url}/controllers/custom_request_image.php?request=${requestId}&kind=${kind}`;
      const res = await customer.request.get(url);
      assert.equal(res.status(), 200);
      assert.deepEqual(await res.body(), expectedBuf, `revised ${kind} matches expected bytes`);
    }

    assert.deepEqual(errors, [], "zero uncaught browser page errors");
  } finally {
    await browser?.close();
    await env.close();
  }
});
