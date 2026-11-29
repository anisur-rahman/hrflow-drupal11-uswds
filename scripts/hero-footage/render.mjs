// Renders the hero loop to JPEG frames: node render.mjs <output-dir> [frames]
// Playwright is resolved from the theme's node_modules.
import { mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../web/themes/custom/hrflow_uswds/package.json', import.meta.url));
const { chromium } = require('@playwright/test');

const [out, count = '300'] = process.argv.slice(2);
const frames = Number(count);
mkdirSync(out, { recursive: true });
const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
await page.goto(new URL('./render.html', import.meta.url).href);
const canvas = page.locator('canvas');
for (let i = 0; i < frames; i++) {
  await page.evaluate((t) => window.render(t), i / frames);
  await canvas.screenshot({ path: `${out}/frame-${String(i).padStart(4, '0')}.jpg`, type: 'jpeg', quality: 92 });
}
await browser.close();
console.log(`Rendered ${frames} frames to ${out}`);
