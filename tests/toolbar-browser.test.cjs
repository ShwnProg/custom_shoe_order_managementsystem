const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const { captureToolbar } = require('../tools/capture-toolbar.cjs');

test('workspace toolbar: responsive actions, anchored accessible menu and preserved tray', { timeout: 240000 }, async () => {
  const metrics = await captureToolbar('after', async (page, width, folder) => {
    const trigger = page.locator('.workspace-more-trigger');
    const menu = page.locator('.workspace-toolbar-menu');
    const ready = () => page.waitForFunction(() => document.querySelector('.workspace-actions .studio-primary')?.disabled === false);
    const open = () => trigger.click();
    const assertClosed = async () => {
      assert.equal(await menu.isVisible(), false);
      assert.equal(await trigger.getAttribute('aria-expanded'), 'false');
    };
    const geometry = () => page.locator('.workspace-tray').evaluate(n => {
      const r = n.getBoundingClientRect();
      return { x: r.x + scrollX, y: r.y + scrollY, width: r.width, height: r.height };
    });
    const before = await geometry();
    await assertClosed();
    await open();
    assert.equal(await trigger.getAttribute('aria-expanded'), 'true');
    assert.deepEqual(await geometry(), before);
    const bounds = await menu.boundingBox(), anchor = await trigger.boundingBox();
    assert(Math.abs(bounds.x + bounds.width - anchor.x - anchor.width) < 1);
    assert(bounds.x >= 0 && bounds.x + bounds.width <= width);
    assert(bounds.y >= anchor.y + anchor.height);
    await page.screenshot({ path: `${folder}/more-${width}.png`, fullPage: true });
    await page.keyboard.press('Escape');
    await assertClosed();
    assert(await trigger.evaluate(n => n === document.activeElement));
    await open();
    await page.locator('.workspace-meta > span').click();
    await assertClosed();
    await trigger.focus();
    await page.keyboard.press('ArrowUp');
    assert.equal(await page.locator(':focus').textContent(), 'Reset design');
    await page.keyboard.press('Home');
    assert.equal(await page.locator(':focus').textContent(), width <= 900 ? 'Save Design' : 'Reset design');
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('End');
    assert.equal(await page.locator(':focus').textContent(), 'Reset design');
    await page.keyboard.press('Tab');
    await assertClosed();

    // The existing transparent bitmap must retain its natural aspect ratio.
    const logo = await page.locator('.workspace-toolbar-logo img').evaluate(n => {
      const c = document.createElement('canvas'); c.width = n.naturalWidth; c.height = n.naturalHeight;
      const ctx = c.getContext('2d'); ctx.drawImage(n, 0, 0);
      return { alpha: ctx.getImageData(0, 0, 1, 1).data[3], ratio: n.clientWidth / n.clientHeight, natural: n.naturalWidth / n.naturalHeight };
    });
    assert.equal(logo.alpha, 0);
    assert(Math.abs(logo.ratio - logo.natural) < 0.2);

    // A paid material must update both the headline and details from state.
    await page.getByRole('tab', { name: 'Material', exact: true }).click();
    await page.locator('[data-option-id="1201203"]').click();
    await ready();
    const price = await page.locator('.workspace-live-price').innerText();
    assert.match(price, /2,750/);
    if (width <= 760) {
      await open();
      await page.locator('.workspace-menu-price').click();
      await assertClosed();
      const dialog = page.getByRole('dialog', { name: 'Price details', exact: true });
      assert(await dialog.isVisible());
      assert((await dialog.innerText()).includes(price));
      await dialog.getByRole('button', { name: 'Close' }).click();
    } else {
      await page.locator('.workspace-price-breakdown summary').click();
      assert((await page.locator('.workspace-price-breakdown > div').innerText()).includes(price));
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('.workspace-price-breakdown').getAttribute('open'), null);
    }
    if (width <= 900) { await open(); await page.locator('.workspace-menu-save').click(); }
    else await page.locator('.workspace-actions > .studio-secondary').click();
    const save = page.getByRole('dialog', { name: 'Save your design', exact: true });
    assert(await save.isVisible());
    await save.locator('input').fill(`Toolbar check ${width}`);
    await save.getByRole('button', { name: 'Save design', exact: true }).click();
    await save.waitFor({ state: 'hidden' });
    assert.match(await page.locator('.workspace-state').innerText(), /Saved/);
    await page.reload();
    await ready();
    assert.equal(await page.locator('.workspace-live-price').innerText(), price);

    await open();
    await page.getByRole('menuitem', { name: 'Reset design' }).click();
    await assertClosed();
    const reset = page.getByRole('dialog', { name: 'Reset design?', exact: true });
    assert(await reset.isVisible());
    await reset.getByRole('button', { name: 'Keep editing', exact: true }).click();
    assert.equal(await page.locator('.workspace-live-price').innerText(), price);
    await open();
    await page.getByRole('menuitem', { name: 'Reset design' }).click();
    await reset.getByRole('button', { name: 'Reset design', exact: true }).click();
    await ready();
    assert.match(await page.locator('.workspace-live-price').innerText(), /2,400/);
    for (const selector of ['.workspace-back', '.workspace-toolbar-logo']) {
      await page.locator(selector).click();
      const leave = page.getByRole('dialog', { name: 'Leave this design?', exact: true });
      assert(await leave.isVisible());
      await leave.getByRole('button', { name: 'Keep Editing', exact: true }).click();
    }
    await page.getByRole('button', { name: 'Finish Editing', exact: true }).click();
    assert(await page.locator('#studio-review').isVisible());
    await page.getByRole('button', { name: 'Back to Editing', exact: true }).click();
    assert(await page.locator('#studio-editor').isVisible());
    // Start each viewport with the same default appearance and baseline.
    await page.evaluate(() => localStorage.clear());
  });
  const baseline = JSON.parse(await fs.readFile('artifacts/toolbar-review/before/metrics.json', 'utf8'));
  for (const row of metrics) {
    const original = baseline.find(b => b.width === row.width);
    assert.deepEqual(row.tray, original.tray, `Tray geometry at ${row.width}`);
    assert.deepEqual(row.stage, original.stage, `Viewer geometry at ${row.width}`);
    assert.equal(row.overflow, false);
    // Exact PNG equality proves all lower controls have identical pixels.
    const before = await fs.readFile(`artifacts/toolbar-review/before/tray-${row.width}.png`);
    const after = await fs.readFile(`artifacts/toolbar-review/after/tray-${row.width}.png`);
    assert(before.equals(after), `Tray pixels at ${row.width}`);
    if (row.width > 760) assert.equal(row.toolbar.height, 68);
  }
});
