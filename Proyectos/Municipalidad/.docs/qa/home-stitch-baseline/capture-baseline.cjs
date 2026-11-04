const { chromium } = require('D:/GeboArt.Dev/kelororiginalclothing.com/frontend/node_modules/playwright-core');
const fs = require('fs');
const path = require('path');
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Users/geboa/AppData/Local/ms-playwright/chromium-1228/chrome-win64/chrome.exe', headless: true });
  const context = await browser.newContext({ ignoreHTTPSErrors: true });
  const page = await context.newPage();
  const evidence = [];
  for (const width of [375, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    await page.goto('https://lmd.local/', { waitUntil: 'networkidle', timeout: 60000 });
    await page.screenshot({ path: path.join(__dirname, `home-before-${width}.png`), fullPage: true });
    const record = await page.evaluate(() => ({
      title: document.title,
      styles: [...document.querySelectorAll('link[rel=stylesheet]')].map(x => x.href),
      mainCount: document.querySelectorAll('main').length,
      header: [...document.querySelectorAll('body > header, body > official-header')].map(x => ({ html: x.outerHTML, width: x.getBoundingClientRect().width, height: x.getBoundingClientRect().height })),
      footer: [...document.querySelectorAll('body > footer')].map(x => ({ html: x.outerHTML, width: x.getBoundingClientRect().width, height: x.getBoundingClientRect().height })),
    }));
    fs.writeFileSync(path.join(__dirname, `home-before-${width}.html`), await page.content());
    evidence.push({ width, ...record });
  }
  fs.writeFileSync(path.join(__dirname, 'browser-before.json'), JSON.stringify(evidence, null, 2));
  await browser.close();
  console.log(JSON.stringify(evidence.map(x => ({ width: x.width, title: x.title, mainCount: x.mainCount, styles: x.styles.filter(s=>s.includes('/themes/')) }))));
})().catch(error => { console.error(error.message); process.exitCode = 1; });
