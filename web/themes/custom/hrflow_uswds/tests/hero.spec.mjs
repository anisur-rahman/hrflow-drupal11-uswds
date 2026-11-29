import { test, expect } from '@playwright/test';

test.describe('cinematic hero', () => {
  test('headline, actions and transparent header overlay the video', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1, name: 'INNOVATION WITHOUT LIMITS.' })).toBeVisible();
    await expect(page.getByText('Transforming enterprises through artificial intelligence')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Explore Our Services' }).first()).toHaveAttribute('href', /#capabilities$/);
    await expect(page.getByRole('link', { name: 'Discuss Your Project' }).first()).toHaveAttribute('href', /\/contact$/);
    const header = page.locator('[data-site-header]');
    await expect(header).toHaveCSS('position', 'fixed');
    const hero = await page.locator('[data-cinematic]').boundingBox();
    const bar = await header.boundingBox();
    expect(hero.y).toBeLessThanOrEqual(1);
    expect(bar.y + bar.height).toBeGreaterThan(hero.y);
    // The capabilities section continues the hero's dark background.
    await expect(page.locator('#capabilities')).toHaveCSS('background-color', 'rgb(8, 8, 8)');
  });

  test('video autoplays muted, loops and can be paused and resumed', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/');
    const video = page.locator('[data-cinematic-video]');
    await expect(video).toHaveJSProperty('muted', true);
    await expect(video).toHaveAttribute('loop', '');
    await expect(video).toHaveAttribute('poster', /hero-poster/);
    await expect.poll(() => video.evaluate((v) => !v.paused && v.readyState >= 2), { timeout: 15_000 }).toBe(true);
    const pause = page.getByRole('button', { name: 'Pause background video' });
    await pause.focus();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('button', { name: 'Play background video' })).toBeVisible();
    await expect.poll(() => video.evaluate((v) => v.paused)).toBe(true);
    await page.getByRole('button', { name: 'Play background video' }).click();
    await expect.poll(() => video.evaluate((v) => v.paused)).toBe(false);
  });

  test('reduced motion keeps the video paused on the poster', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    const video = page.locator('[data-cinematic-video]');
    await page.waitForTimeout(1500);
    expect(await video.evaluate((v) => v.paused)).toBe(true);
    await expect(page.locator('.cinematic__poster')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Play background video' })).toBeVisible();
  });

  test('a skipped source does not hide the video control', async ({ page }) => {
    // Browsers fire "error" on a <source> whose media query does not match.
    // That must not be treated as a playback failure.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    const control = page.getByRole('button', { name: 'Play background video' });
    await expect(control).toBeVisible();
    await page.locator('[data-cinematic-video] source[media]').dispatchEvent('error');
    await page.waitForTimeout(100);
    await expect(control).toBeVisible();
  });

  test('loading the video causes no layout shift', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.addInitScript(() => {
      window.__cls = 0;
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) if (!entry.hadRecentInput) window.__cls += entry.value;
      }).observe({ type: 'layout-shift', buffered: true });
    });
    await page.goto('/', { waitUntil: 'networkidle' });
    await page.waitForTimeout(2000);
    expect(await page.evaluate(() => window.__cls)).toBeLessThan(0.05);
  });

  test('the hero fills the viewport without horizontal scrolling', async ({ page }) => {
    await page.goto('/');
    const viewport = page.viewportSize();
    const box = await page.locator('[data-cinematic]').boundingBox();
    expect(box.width).toBeGreaterThanOrEqual(viewport.width - 1);
    expect(box.height).toBeGreaterThanOrEqual(viewport.height * 0.9);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(viewport.width);
  });
});
