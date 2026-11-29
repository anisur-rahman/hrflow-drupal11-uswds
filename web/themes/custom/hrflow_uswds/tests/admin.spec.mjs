import { test, expect } from '@playwright/test';
import { only, loginUrl } from './helpers.mjs';

test.describe('Drupal administration', () => {
  only(test, 'desktop');
  test.describe.configure({ mode: 'serial' });

  test.beforeEach(async ({ page, baseURL }) => {
    await page.goto(loginUrl(baseURL));
    await expect(page).not.toHaveURL(/user\/login/);
  });

  test('editors can add Paragraph sections to a service', async ({ page }) => {
    await page.goto('/node/add/service');
    await expect(page.getByLabel('Title', { exact: true })).toBeVisible();
    await expect(page.getByLabel('Service area')).toBeVisible();
    await expect(page.getByRole('button', { name: /Add Section/ })).toBeVisible();
    await page.getByRole('button', { name: /Add Section/ }).click();
    const dialog = page.getByRole('dialog');
    for (const type of ['FAQ Accordion', 'Process Timeline', 'Service Card Grid', 'Hero Video', 'Video Section', 'Statistics']) {
      await expect(dialog.getByRole('button', { name: type, exact: true }).or(dialog.getByRole('link', { name: type, exact: true }))).toBeVisible();
    }
  });

  test('Layout Builder is available for services', async ({ page }) => {
    await page.goto('/admin/structure/types/manage/service/display/default/layout');
    await expect(page.getByRole('heading', { name: /Edit layout for Service/ })).toBeVisible();
    await expect(page.getByRole('link', { name: /Add block/ }).first()).toBeVisible();
  });

  test('the home hero is editable through Drupal fields', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('link', { name: 'Edit', exact: true }).first().click();
    await expect(page.getByLabel('Hero headline')).toHaveValue('INNOVATION WITHOUT LIMITS.');
    await expect(page.getByText('Hero video (MP4)')).toBeVisible();
    await expect(page.getByText('Hero poster image')).toBeVisible();
  });

  test('menus, views, media and webform admin pages load', async ({ page }) => {
    for (const [path, heading] of [
      ['/admin/structure/menu/manage/main', /Main navigation/],
      ['/admin/structure/views/view/hrflow_portfolio', /Portfolio/],
      ['/admin/content/media', /Media/],
      ['/media/add/image', /Add Image/],
      ['/admin/structure/webform/manage/hrflow_consultation/results/submissions', /Project consultation/],
      ['/admin/structure/taxonomy/manage/technology/overview', /Technologies/],
    ]) {
      const response = await page.goto(path);
      expect(response?.status(), path).toBe(200);
      await expect(page.getByRole('heading', { level: 1 }).first(), path).toHaveText(heading);
    }
  });
});
