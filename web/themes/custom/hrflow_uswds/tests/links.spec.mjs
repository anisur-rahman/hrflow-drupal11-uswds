import { test, expect } from '@playwright/test';
import { pages, only } from './helpers.mjs';

test.describe('links', () => {
  only(test, 'desktop');
  test.setTimeout(240_000);

  test('every internal link on the primary pages resolves', async ({ page, request, baseURL }) => {
    const origin = new URL(baseURL).origin;
    const links = new Set();
    for (const { path } of pages) {
      await page.goto(path);
      for (const href of await page.locator('a[href]').evaluateAll((anchors) => anchors.map((a) => a.href))) {
        const url = new URL(href);
        if (url.origin === origin && !url.pathname.startsWith('/user/logout')) links.add(url.pathname + url.search);
      }
    }
    const broken = [];
    for (const link of links) {
      const response = await request.get(link);
      if (response.status() >= 400) broken.push(`${response.status()} ${link}`);
    }
    expect(broken).toEqual([]);
    expect(links.size).toBeGreaterThan(60);
  });
});
