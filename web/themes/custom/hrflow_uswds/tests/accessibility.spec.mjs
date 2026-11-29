import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const representative = [
  '/', '/services', '/services/drupal', '/services/drupal/drupal-7-migration', '/solutions/knowledge-workflows',
  '/portfolio', '/portfolio/hrflow-ai-knowledge-hub', '/insights', '/drupal-migration-guide', '/technology-stack',
  '/our-approach', '/about', '/contact', '/accessibility', '/search?keys=drupal',
];

for (const path of representative) {
  test(`axe: ${path}`, async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(path);
    const results = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'section508', 'best-practice'])
      .analyze();
    const summary = results.violations.map((v) => `${v.id} (${v.impact}): ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`);
    expect(summary).toEqual([]);
  });
}

test('axe: contact form with validation errors', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto('/contact');
  await page.waitForTimeout(3500);
  await page.getByRole('button', { name: 'Send project inquiry' }).click();
  await expect(page.locator('[data-drupal-messages]')).toBeVisible();
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
  expect(results.violations.map((v) => v.id)).toEqual([]);
});
