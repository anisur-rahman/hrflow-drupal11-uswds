import { readFileSync } from 'node:fs';
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const pages = JSON.parse(readFileSync(new URL('../../../../../seed/pages.json', import.meta.url), 'utf8'));

for (const { path } of pages) {
  test(`renders ${path}`, async ({ page }) => {
    const response = await page.goto(path);
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('main').getByRole('heading', { level: 1 })).toHaveCount(1);
  });
}

test('hero actions and reduced motion', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto('/');
  await expect(page.getByRole('heading', { level: 1, name: 'INNOVATION WITHOUT LIMITS.' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Explore Our Services' })).toHaveAttribute('href', /#capabilities$/);
  await expect(page.getByRole('link', { name: 'Discuss Your Project' }).first()).toHaveAttribute('href', /\/contact$/);
  const video = page.locator('.cinematic video').first();
  await expect.poll(() => video.evaluate((element) => element.paused)).toBe(true);
  await page.getByRole('button', { name: 'Play background video' }).click();
  await expect(page.getByRole('button', { name: 'Pause background video' })).toBeVisible();
  await page.getByRole('button', { name: 'Pause background video' }).click();
  await expect.poll(() => video.evaluate((element) => element.paused)).toBe(true);
});

test('desktop menu opens by keyboard and restores focus on Escape', async ({ page }) => {
  await page.goto('/');
  const services = page.getByRole('button', { name: 'Services' });
  await services.focus();
  await page.keyboard.press('Enter');
  await expect(services).toHaveAttribute('aria-expanded', 'true');
  await page.keyboard.press('Tab');
  await expect(page.getByRole('link', { name: 'Services overview' })).toBeFocused();
  await page.keyboard.press('Escape');
  await expect(services).toBeFocused();
  await expect(services).toHaveAttribute('aria-expanded', 'false');
});

test('mobile navigation collapses and links remain reachable', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/');
  const menu = page.getByRole('button', { name: 'Menu' });
  await expect(menu).toHaveAttribute('aria-expanded', 'false');
  await menu.click();
  const navigation = page.getByRole('navigation', { name: 'Primary navigation' });
  await navigation.getByRole('button', { name: 'Services' }).click();
  await navigation.getByRole('link', { name: 'Drupal 7 Migration' }).click();
  await expect(page.getByRole('heading', { level: 1, name: 'Drupal 7 Migration' })).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
});

test('published content populates the portfolio and insights listings', async ({ page }) => {
  await page.goto('/portfolio');
  await expect(page.getByRole('link', { name: 'Publishing Platform Renewal' })).toBeVisible();
  await page.goto('/insights');
  await expect(page.getByRole('link', { name: 'Drupal Migration Guide' }).first()).toBeVisible();
});

test('consultation form exposes required fields', async ({ page }) => {
  await page.goto('/contact');
  for (const label of ['Name', 'Work email', 'Project overview']) {
    await expect(page.getByLabel(label, { exact: true })).toHaveAttribute('required', '');
  }
});

for (const path of ['/', '/services/drupal/drupal-7-migration', '/portfolio', '/contact']) {
  test(`axe accessibility on ${path}`, async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(path);
    const results = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'section508'])
      .analyze();
    expect(results.violations).toEqual([]);
  });
}
