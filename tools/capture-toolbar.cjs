const fs = require('node:fs/promises');
const path = require('node:path');
const { startPhpServer } = require('./php-server.cjs');
const { chromium } = require(path.join(process.env.TEMP, 'soleform-dom-check/node_modules/playwright'));

async function captureToolbar(phase = 'before', verify) {
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({ channel: 'msedge', headless: true, args: ['--enable-unsafe-swiftshader'] });
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.route('https://**/*', r => r.abort());
    const folder = `artifacts/toolbar-review/${phase}`;
    await fs.mkdir(folder, { recursive: true });
    const metrics = [];
    for (const [width, height] of [[1366, 768], [1440, 1000], [1024, 768], [768, 900], [390, 950], [320, 950]]) {
      await page.setViewportSize({ width, height });
      await page.goto(server.url + '/index.php?page=customize&template=white-court');
      await page.waitForFunction(() => document.querySelector('.workspace-actions .studio-primary')?.disabled === false);
      await page.screenshot({ path: `${folder}/${width}.png`, fullPage: true });
      await page.locator('.workspace-tray').screenshot({ path: `${folder}/tray-${width}.png` });
      metrics.push(await page.evaluate(() => {
        const box = s => {
          const { x, y, width, height } = document.querySelector(s).getBoundingClientRect();
          return { x, y, width, height };
        };
        return { width: innerWidth, toolbar: box('.workspace-bar'), stage: box('.workspace-stage'), tray: box('.workspace-tray'), overflow: document.documentElement.scrollWidth > innerWidth };
      }));
      if (verify) await verify(page, width, folder);
    }
    if (errors.length) throw Error(errors.join('\n'));
    await fs.writeFile(`${folder}/metrics.json`, JSON.stringify(metrics, null, 2));
    return metrics;
  } finally {
    await browser?.close();
    await server.close();
  }
}
module.exports = { captureToolbar };
if (require.main === module) captureToolbar(process.argv[2]).then(console.log).catch(e => { console.error(e); process.exitCode = 1; });
