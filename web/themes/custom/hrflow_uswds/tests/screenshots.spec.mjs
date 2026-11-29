import { test } from '@playwright/test';

// Captures reference screenshots into docs/screenshots (npm run screenshots).
const targets = [
  ['home', '/'], ['service', '/services/drupal/drupal-7-migration'], ['services-directory', '/services'],
  ['project', '/portfolio/hrflow-ai-knowledge-hub'], ['portfolio', '/portfolio'], ['insight', '/drupal-migration-guide'],
  ['contact', '/contact'], ['technology-stack', '/technology-stack'],
];
const out = new URL('../../../../../docs/screenshots/', import.meta.url).pathname;

for (const [name, path] of targets) {
  test(`screenshot ${name}`, async ({ page }, info) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(path, { waitUntil: 'networkidle' });
    // Load lazy images before a full-page capture.
    await page.evaluate(async () => {
      for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); }
      window.scrollTo(0, 0);
    });
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: `${out}${name}-${info.project.name}.png`, fullPage: name !== 'home' || info.project.name !== 'desktop' });
  });
}

test('screenshot mega menu', async ({ page }, info) => {
  test.skip(info.project.name !== 'desktop');
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto('/');
  await page.getByRole('button', { name: 'Services' }).click();
  await page.screenshot({ path: `${out}mega-menu-desktop.png` });
});
