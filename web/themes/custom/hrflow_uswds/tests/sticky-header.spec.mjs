import { test, expect } from '@playwright/test';

const transparent = 'rgba(0, 0, 0, 0)';

for (const path of ['/', '/services/drupal/drupal-7-migration']) {
  test(`header stays pinned while scrolling ${path}`, async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(path);
    const header = page.locator('[data-site-header]');
    await expect(header).not.toHaveClass(/is-scrolled/);
    await page.mouse.wheel(0, 2500);
    await expect(header).toHaveClass(/is-scrolled/);
    const box = await header.boundingBox();
    expect(Math.round(box.y)).toBe(0);
    await expect(header).toBeInViewport();
    expect(await header.evaluate((el) => getComputedStyle(el).backgroundColor)).not.toBe(transparent);
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(header).not.toHaveClass(/is-scrolled/);
  });
}

test('in-page anchors are not hidden behind the sticky header', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto('/');
  await page.getByRole('link', { name: 'Explore Our Services' }).first().click();
  await expect(page).toHaveURL(/#capabilities$/);
  await page.waitForTimeout(300);
  const header = await page.locator('[data-site-header]').boundingBox();
  const heading = await page.locator('#capabilities h2').boundingBox();
  expect(heading.y).toBeGreaterThanOrEqual(header.y + header.height);
});

test('mega menu works from the sticky header after scrolling', async ({ page }, info) => {
  test.skip(info.project.name !== 'desktop');
  await page.goto('/about');
  await page.mouse.wheel(0, 1500);
  const services = page.getByRole('button', { name: 'Services' });
  await services.click();
  const panel = page.locator(`#${await services.getAttribute('aria-controls')}`);
  await expect(panel).toBeInViewport();
  await page.keyboard.press('Escape');
  await expect(panel).toBeHidden();
});
