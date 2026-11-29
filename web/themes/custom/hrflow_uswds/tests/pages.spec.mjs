import { test, expect } from '@playwright/test';
import { pages, only, watchErrors } from './helpers.mjs';

test.describe('primary pages', () => {
  only(test, 'desktop');
  for (const { path, title } of pages) {
    test(`renders ${path}`, async ({ page }) => {
      const errors = watchErrors(page);
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      const main = page.getByRole('main');
      await expect(main.getByRole('heading', { level: 1 })).toHaveCount(1);
      if (path !== '/') await expect(main.getByRole('heading', { level: 1 })).toHaveText(title);
      await expect(page).toHaveTitle(/HRFlow Technologies/);
      await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', /.{40,}/);
      await expect(page.locator('link[rel="canonical"]')).toHaveCount(1);
      await expect(page.locator('a.usa-skipnav')).toHaveAttribute('href', '#main-content');
      // Every page carries meaningful content rather than a stub.
      const words = (await main.innerText()).split(/\s+/).filter(Boolean).length;
      expect(words).toBeGreaterThan(80);
      expect(errors).toEqual([]);
    });
  }

  test('page content is unique across the 46 pages', async ({ page }) => {
    const seen = new Map();
    for (const { path } of pages) {
      await page.goto(path);
      const text = (await page.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 600);
      expect(seen.has(text), `${path} duplicates ${seen.get(text)}`).toBe(false);
      seen.set(text, path);
    }
  });

  test('no government banner or seal is present', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('.usa-banner')).toHaveCount(0);
    await expect(page.getByText('An official website of the United States government')).toHaveCount(0);
  });
});
