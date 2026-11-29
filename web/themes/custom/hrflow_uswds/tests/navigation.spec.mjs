import { test, expect } from '@playwright/test';
import { only } from './helpers.mjs';

test.describe('desktop mega menu', () => {
  only(test, 'desktop');

  test('opens by keyboard, exposes state and closes with Escape', async ({ page }) => {
    await page.goto('/');
    const services = page.getByRole('button', { name: 'Services' });
    await expect(services).toHaveAttribute('aria-expanded', 'false');
    await services.focus();
    await page.keyboard.press('Enter');
    await expect(services).toHaveAttribute('aria-expanded', 'true');
    const panel = page.locator(`#${await services.getAttribute('aria-controls')}`);
    await expect(panel).toBeVisible();
    for (const group of ['Drupal', 'AI Engineering', 'Cloud and DevOps', 'Software Development', 'SharePoint and eForms', 'Mobile Development', 'Hosting and Support']) {
      await expect(panel.getByRole('link', { name: group, exact: true })).toBeVisible();
    }
    await page.keyboard.press('Tab');
    await expect(panel.getByRole('link', { name: 'View all services' })).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(services).toBeFocused();
    await expect(services).toHaveAttribute('aria-expanded', 'false');
    await expect(panel).toBeHidden();
  });

  test('only one panel is open and clicking outside closes it', async ({ page }) => {
    await page.goto('/about');
    await page.getByRole('button', { name: 'Services' }).click();
    await page.getByRole('button', { name: 'Solutions' }).click();
    await expect(page.getByRole('button', { name: 'Services' })).toHaveAttribute('aria-expanded', 'false');
    await expect(page.getByRole('button', { name: 'Solutions' })).toHaveAttribute('aria-expanded', 'true');
    await page.mouse.click(10, 600);
    await expect(page.getByRole('button', { name: 'Solutions' })).toHaveAttribute('aria-expanded', 'false');
  });

  test('menu links navigate to service pages', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('button', { name: 'Services' }).click();
    await page.getByRole('link', { name: 'Kubernetes and Amazon EKS' }).click();
    await expect(page).toHaveURL(/\/services\/cloud-devops\/kubernetes-eks$/);
    await expect(page.getByRole('navigation', { name: 'Breadcrumb' })).toContainText('Cloud and DevOps');
  });

  test('focus is visible on interactive elements', async ({ page }) => {
    await page.goto('/about');
    await page.keyboard.press('Tab');
    const skip = page.locator('a.usa-skipnav');
    await expect(skip).toBeFocused();
    await expect(skip).toBeInViewport();
    await page.keyboard.press('Tab');
    const outline = await page.evaluate(() => getComputedStyle(document.activeElement).outlineStyle);
    expect(outline).not.toBe('none');
  });
});

test.describe('compact navigation', () => {
  only(test, 'tablet', 'mobile');

  test('menu toggle collapses navigation and links stay reachable', async ({ page }) => {
    await page.goto('/');
    const toggle = page.getByRole('button', { name: 'Menu' });
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(page.getByRole('navigation', { name: 'Primary' })).toBeHidden();
    await toggle.click();
    const nav = page.getByRole('navigation', { name: 'Primary' });
    await expect(nav).toBeVisible();
    await nav.getByRole('button', { name: 'Services' }).click();
    await nav.getByRole('link', { name: 'Drupal 7 Migration' }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Drupal 7 Migration' })).toBeVisible();
  });

  test('Escape closes the menu and returns focus to the toggle', async ({ page }) => {
    await page.goto('/about');
    const toggle = page.getByRole('button', { name: 'Menu' });
    await toggle.click();
    await page.getByRole('navigation', { name: 'Primary' }).getByRole('link', { name: 'Insights' }).focus();
    await page.keyboard.press('Escape');
    await expect(toggle).toBeFocused();
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
  });

  test('pages do not scroll horizontally', async ({ page }) => {
    for (const path of ['/', '/services', '/portfolio', '/portfolio/hrflow-ai-knowledge-hub', '/contact', '/technology-stack']) {
      await page.goto(path);
      const width = page.viewportSize().width;
      expect(await page.evaluate(() => document.documentElement.scrollWidth), path).toBeLessThanOrEqual(width);
    }
  });
});
