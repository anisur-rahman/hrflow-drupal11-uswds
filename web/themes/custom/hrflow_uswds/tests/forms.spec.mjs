import { test, expect } from '@playwright/test';


const mailpit = process.env.HRFLOW_MAILPIT_URL || 'https://hrflow-drupal11.ddev.site:8026';

test.describe('project consultation form', () => {
  test('exposes all fields with labels', async ({ page }) => {
    await page.goto('/contact');
    for (const label of ['Full name', 'Company name', 'Email', 'Phone', 'Service of interest', 'Estimated project budget', 'Project description']) {
      await expect(page.getByLabel(label, { exact: false }).first()).toBeVisible();
    }
    await expect(page.getByRole('checkbox', { name: /I agree that HRFlow Technologies may store/ })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Send project inquiry' })).toBeVisible();
  });

  test('server-side validation reports accessible errors', async ({ page }) => {
    test.skip(!['desktop', 'mobile'].includes(test.info().project.name));
    await page.goto('/contact');
    await page.waitForTimeout(3500);
    await page.getByLabel('Email').fill('not-an-email');
    await page.getByRole('button', { name: 'Send project inquiry' }).click();
    const summary = page.locator('[data-drupal-messages] [role="alert"]');
    await expect(summary).toBeVisible();
    await expect(summary).toContainText(/error/i);
    for (const message of ['Enter your full name.', 'Select the service area closest to your project.', 'Describe your project.', 'Confirm that we may store your details to respond.']) {
      await expect(page.getByText(message).first()).toBeVisible();
    }
    await expect(page.getByText(/not valid|valid email/i).first()).toBeVisible();
    await expect(page.getByLabel('Full name')).toHaveAttribute('aria-invalid', 'true');
  });

  test('a valid inquiry is confirmed and captured by Mailpit', async ({ page, request }) => {
    test.skip(test.info().project.name !== 'desktop');
    const name = `Playwright Tester ${Date.now()}`;
    await page.goto('/contact');
    await page.getByLabel('Full name').fill(name);
    await page.getByLabel('Company name').fill('Example Organization');
    await page.getByLabel('Email').fill('tester@example.com');
    await page.getByLabel('Phone').fill('+1 202 555 0100');
    await page.getByLabel('Service of interest').selectOption({ label: 'Drupal' });
    await page.getByLabel('Estimated project budget').selectOption({ label: 'Not yet determined' });
    await page.getByLabel('Project description').fill('Automated test submission: planning a Drupal 7 to Drupal 11 migration with about 4,000 nodes.');
    await page.locator('label.usa-checkbox__label').click({ position: { x: 4, y: 8 } });
    await expect(page.getByRole('checkbox', { name: /I agree/ })).toBeChecked();
    // Honeypot rejects submissions made faster than its time limit.
    await page.waitForTimeout(3500);
    await page.getByRole('button', { name: 'Send project inquiry' }).click();
    await expect(page.getByText('Your project inquiry was received.')).toBeVisible();
    await expect.poll(async () => {
      const response = await request.get(`${mailpit}/api/v1/search?query=${encodeURIComponent(`subject:"${name}"`)}`, { ignoreHTTPSErrors: true });
      return response.ok() ? (await response.json()).messages_count : -1;
    }, { timeout: 15_000 }).toBeGreaterThan(0);
  });
});
