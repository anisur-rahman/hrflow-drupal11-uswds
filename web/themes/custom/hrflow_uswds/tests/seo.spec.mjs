import { test, expect } from '@playwright/test';
import { only } from './helpers.mjs';

test.describe('SEO', () => {
  only(test, 'desktop');

  test('home page has Open Graph, canonical and Organization structured data', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('meta[property="og:title"]')).toHaveAttribute('content', /HRFlow/);
    await expect(page.locator('meta[property="og:image"]')).toHaveAttribute('content', /hero-poster\.jpg$/);
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /\/$/);
    const data = await page.locator('script[type="application/ld+json"]').allTextContents();
    expect(data.join('')).toContain('"Organization"');
  });

  test('insights publish Article structured data', async ({ page }) => {
    await page.goto('/drupal-migration-guide');
    const data = JSON.parse((await page.locator('script[type="application/ld+json"]').first().textContent()) || '{}');
    expect(JSON.stringify(data)).toContain('"Article"');
    await expect(page.locator('meta[property="og:type"]')).toHaveAttribute('content', 'article');
  });

  test('XML sitemap lists primary pages', async ({ request }) => {
    const response = await request.get('/sitemap.xml');
    expect(response.ok()).toBeTruthy();
    const xml = await response.text();
    for (const path of ['/services/drupal', '/portfolio/hrflow-ai-knowledge-hub', '/drupal-migration-guide', '/services']) {
      expect(xml).toContain(`${path}</loc>`);
    }
  });

  test('duplicate home alias redirects to the front page', async ({ request }) => {
    const response = await request.get('/home', { maxRedirects: 0 });
    expect(response.status()).toBe(301);
    expect(response.headers().location).toMatch(/\/$/);
  });
});
