// Captures every published page for the GitHub screenshot gallery.
//
//   node scripts/capture-pages.mjs            (from the project root)
//   HRFLOW_BASE_URL=https://example.test node scripts/capture-pages.mjs
//
// Output: docs/screenshots/pages/{desktop,mobile,thumbs}/<slug>.jpg and
// docs/SCREENSHOTS.md. Pages come from seed/content/*.json plus Views pages.
import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const root = new URL('../', import.meta.url);
const require = createRequire(new URL('web/themes/custom/hrflow_uswds/package.json', root));
const { chromium } = require('@playwright/test');

const base = process.env.HRFLOW_BASE_URL || 'https://hrflow-drupal11.ddev.site';
const out = new URL('docs/screenshots/pages/', root).pathname;
const groups = {
  landing: 'Home', service: 'Services', solution: 'Solutions', project: 'Portfolio projects',
  insight: 'Insights', page: 'Company, resources and legal', view: 'Listings and search',
};

const pages = [];
for (const file of readdirSync(new URL('seed/content/', root)).filter((f) => /^\d.*\.json$/.test(f)).sort()) {
  for (const item of JSON.parse(readFileSync(new URL(`seed/content/${file}`, root), 'utf8'))) {
    pages.push({ title: item.title, path: item.path === '/home' ? '/' : item.path, type: item.type });
  }
}
pages.push(
  { title: 'Services directory', path: '/services', type: 'view' },
  { title: 'Solutions', path: '/solutions', type: 'view' },
  { title: 'Search results', path: '/search?keys=drupal', type: 'view' },
);
const slug = (path) => (path === '/' ? 'home' : path.replace(/^\//, '').replace(/\?.*$/, '-results').replace(/[^a-z0-9]+/gi, '-'));

for (const dir of ['desktop', 'mobile', 'thumbs']) mkdirSync(out + dir, { recursive: true });
const browser = await chromium.launch();
const viewports = { desktop: { width: 1440, height: 900 }, mobile: { width: 390, height: 844 } };
const failures = [];

for (const [name, viewport] of Object.entries(viewports)) {
  const context = await browser.newContext({ viewport, ignoreHTTPSErrors: true, reducedMotion: 'reduce', isMobile: name === 'mobile', hasTouch: name === 'mobile' });
  const page = await context.newPage();
  for (const entry of pages) {
    const response = await page.goto(base + entry.path, { waitUntil: 'networkidle' });
    if (!response || response.status() !== 200) {
      failures.push(`${response?.status()} ${entry.path}`);
      continue;
    }
    // Scroll through the page so lazy images load, then return to the top.
    await page.evaluate(async () => {
      for (let y = 0; y < document.body.scrollHeight; y += 700) {
        window.scrollTo(0, y);
        await new Promise((resolve) => setTimeout(resolve, 50));
      }
      window.scrollTo(0, 0);
    });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(200);
    const file = `${slug(entry.path)}.jpg`;
    await page.screenshot({ path: `${out}${name}/${file}`, fullPage: true, type: 'jpeg', quality: 72 });
    if (name === 'desktop') {
      await page.screenshot({ path: `${out}thumbs/${file}`, type: 'jpeg', quality: 70, scale: 'css', clip: { x: 0, y: 0, width: 1440, height: 900 } });
    }
    process.stdout.write('.');
  }
  await context.close();
}
await browser.close();

// Gallery markdown, grouped by content type.
const lines = [
  '# Page screenshots',
  '',
  `All ${pages.length} published pages of the HRFlow Technologies site, captured from the local DDEV build on ${new Date().toISOString().slice(0, 10)} with reduced motion (the hero shows its poster frame).`,
  '',
  'Select a thumbnail for the full-length desktop capture. Mobile captures are 390 px wide.',
  '',
  'Regenerate with `node scripts/capture-pages.mjs` from the project root.',
  '',
];
for (const [type, heading] of Object.entries(groups)) {
  const items = pages.filter((p) => p.type === type);
  if (!items.length) continue;
  lines.push(`## ${heading} (${items.length})`, '', '| Page | Desktop | Mobile |', '|---|---|---|');
  for (const item of items) {
    const file = `${slug(item.path)}.jpg`;
    lines.push(`| **${item.title}**<br>\`${item.path}\` | [<img src="screenshots/pages/thumbs/${file}" width="360" alt="${item.title}, desktop">](screenshots/pages/desktop/${file}) | [Full page](screenshots/pages/mobile/${file}) |`);
  }
  lines.push('');
}
writeFileSync(new URL('docs/SCREENSHOTS.md', root), lines.join('\n'));
console.log(`\nCaptured ${pages.length} pages × 2 viewports.${failures.length ? ` Failed: ${failures.join(', ')}` : ''}`);
