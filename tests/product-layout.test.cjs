const test = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs/promises");
const path = require("node:path");
const os = require("node:os");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(
    path.join(
        process.env.SOLEFORM_TEST_MODULES ||
            path.join(os.tmpdir(), "soleform-dom-check", "node_modules"),
        "playwright",
    ),
);
const output = path.join(os.tmpdir(), "soleform-dom-check", "screenshots");
test(
    "responsive product layout and shopping controls in Edge",
    { timeout: 120000 },
    async () => {
        const server = await startPhpServer();
        let browser;
        try {
            browser = await chromium.launch({
                channel: "msedge",
                headless: true,
            });
            await fs.mkdir(output, { recursive: true });
            const errors = [];
            const page = await browser.newPage();
            page.on("pageerror", (e) => errors.push(e.message));
            const url =
                server.url + "/index.php?page=product&slug=form-one-low";
            const metrics = [];
            for (const [width, height] of [
                [1440, 900],
                [1280, 800],
                [1024, 768],
                [820, 1000],
                [390, 844],
                [320, 740],
                [1440, 620],
            ]) {
                await page.setViewportSize({ width, height });
                await page.goto(url);
                await page
                    .locator("#product-information")
                    .waitFor({ state: "visible" });
                await page.evaluate(() => document.fonts.ready);
                await page.waitForFunction(() =>
                    [...document.querySelectorAll(".gallery img")].every(
                        (i) => i.complete,
                    ),
                );
                const snapshot = async () =>
                    page.evaluate(() => {
                        const rect = (s) => {
                            const r = document
                                .querySelector(s)
                                .getBoundingClientRect();
                            return {
                                top: r.top,
                                bottom: r.bottom,
                                left: r.left,
                                right: r.right,
                                width: r.width,
                                height: r.height,
                            };
                        };
                        return {
                            gallery: rect(".gallery"),
                            panel: rect(".product-info"),
                            layout: rect("#product-content"),
                            details: rect("#product-information"),
                            related: rect("#related-section"),
                            header: rect(".site-header"),
                            sticky: document
                                .querySelector(".gallery")
                                .classList.contains("is-sticky"),
                            position: getComputedStyle(
                                document.querySelector(".gallery"),
                            ).position,
                            overflow:
                                document.documentElement.scrollWidth >
                                innerWidth,
                            sizeHeight: rect(".size-button").height,
                            main: rect(".gallery-main"),
                        };
                    });
                let m = await snapshot();
                assert(!m.overflow, width + " horizontal overflow");
                assert(
                    m.sizeHeight >= 44,
                    "size buttons must have 44px targets",
                );
                assert(
                    m.details.top >= m.layout.bottom + 24,
                    "information follows both columns",
                );
                assert(
                    m.related.top >= m.details.bottom + 24,
                    "recommendations follow information",
                );
                if (width > 900) {
                    assert(
                        Math.abs(m.gallery.top - m.panel.top) < 2,
                        "desktop/tablet columns align",
                    );
                    assert(m.panel.left >= m.gallery.right + 20);
                } else {
                    assert(
                        m.panel.top >= m.gallery.bottom + 20,
                        "mobile gallery first",
                    );
                }
                if (width < 1024)
                    assert.equal(
                        m.position,
                        "static",
                        "sticky disabled below desktop",
                    );
                const fits =
                    width >= 1024 &&
                    Math.ceil(m.gallery.height) <=
                        height - Math.ceil(m.header.height) - 40;
                assert.equal(
                    m.sticky,
                    fits,
                    "sticky enabled only when full gallery fits",
                );
                await page.screenshot({
                    path: path.join(output, width + "x" + height + "-top.png"),
                    fullPage: true,
                });
                if (m.sticky) {
                    const travel = m.layout.height - m.gallery.height;
                    await page.evaluate(
                        ({ top, offset, travel }) =>
                            scrollTo(
                                0,
                                Math.max(
                                    0,
                                    top - offset + Math.min(24, travel / 2),
                                ),
                            ),
                        {
                            top: m.layout.top,
                            offset: Math.ceil(m.header.height) + 20,
                            travel,
                        },
                    );
                    m = await snapshot();
                    if (travel > 4)
                        assert(
                            Math.abs(
                                m.gallery.top -
                                    (Math.ceil(m.header.height) + 20),
                            ) < 2,
                            "gallery remains below header while scrolling",
                        );
                    assert(
                        m.gallery.bottom <= m.layout.bottom + 2,
                        "gallery stays within product section",
                    );
                } else await page.locator("#add-cart").scrollIntoViewIfNeeded();
                await page.screenshot({
                    path: path.join(
                        output,
                        width + "x" + height + "-scrolled.png",
                    ),
                });
                await page.evaluate(() =>
                    scrollTo(
                        0,
                        document
                            .querySelector("#product-information")
                            .getBoundingClientRect().top + scrollY,
                    ),
                );
                m = await snapshot();
                assert(
                    m.gallery.bottom <= m.layout.bottom + 2,
                    "sticky stops at product boundary",
                );
                metrics.push({
                    width,
                    height,
                    galleryHeight: Math.round(m.gallery.height),
                    panelHeight: Math.round(m.panel.height),
                    sticky: fits,
                });
            }
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(url);
            await page.locator("#sizes button").first().waitFor();
            assert.equal(
                await page.locator(".size-field legend").innerText(),
                "Select Size",
            );
            assert(!/\bEU\b/.test(await page.locator("body").innerText()));
            await page.locator("#add-cart").click();
            assert.match(
                await page.locator("#selection-error").innerText(),
                /Choose your size/,
            );
            await page.locator("#sizes button:not([disabled])").first().click();
            await page.locator("#add-cart").click();
            await page.locator("#add-cart").click();
            let cart = await page.evaluate(() =>
                JSON.parse(localStorage.getItem("soleform_cart")),
            );
            assert.equal(cart[0].variantId, 10036);
            assert.equal(cart[0].size, 36);
            assert.equal(cart[0].quantity, 2);
            await page.locator("#buy-now").click();
            assert(await page.locator("#order-summary").isVisible());
            assert(
                !/\bEU\b/.test(
                    await page.locator("#summary-content").innerText(),
                ),
            );
            await page.locator("#order-summary [data-close]").first().click();
            await page.locator("#guide-open").click();
            assert.match(
                await page.locator("#size-guide").innerText(),
                /Foot length \(cm\)/,
            );
            assert(
                !/\bEU\b/.test(await page.locator("#size-guide").innerText()),
            );
            await page.keyboard.press("Escape");
            const before = await page.locator(".gallery-main").boundingBox();
            await page
                .getByRole("button", { name: "Black / White", exact: true })
                .click();
            await page
                .getByRole("button", {
                    name: "Front three-quarter",
                    exact: true,
                })
                .click();
            const after = await page.locator(".gallery-main").boundingBox();
            assert.equal(before.width, after.width);
            assert.equal(before.height, after.height);
            await page.locator("#sizes button:not([disabled])").first().click();
            await page.locator("#add-cart").click();
            cart = await page.evaluate(() =>
                JSON.parse(localStorage.getItem("soleform_cart")),
            );
            assert.equal(cart.length, 2);
            assert.notEqual(cart[0].variantId, cart[1].variantId);
            await page.locator("[data-open-cart]").first().click();
            assert(
                !/\bEU\b/.test(await page.locator("#static-cart").innerText()),
            );
            await page.keyboard.press("Escape");
            // Resizing an already loaded page must update stickiness, including short windows.
            await page.setViewportSize({ width: 390, height: 844 });
            await page.waitForFunction(
                () =>
                    !document
                        .querySelector(".gallery")
                        .classList.contains("is-sticky"),
            );
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.waitForFunction(() =>
                document
                    .querySelector(".gallery")
                    .classList.contains("is-sticky"),
            );
            await page.setViewportSize({ width: 1440, height: 500 });
            await page.waitForFunction(
                () =>
                    !document
                        .querySelector(".gallery")
                        .classList.contains("is-sticky"),
            );
            assert.deepEqual(errors, []);
            console.log(
                JSON.stringify({ metrics, screenshots: output }, null, 2),
            );
        } finally {
            await browser?.close();
            await server.close();
        }
    },
);
