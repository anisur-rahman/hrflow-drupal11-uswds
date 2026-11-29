import { test, expect } from '@playwright/test';
import { only } from './helpers.mjs';

test.describe('Views and search', () => {
  only(test, 'desktop');

  test('services directory filters by practice area and keyword', async ({ page }) => {
    await page.goto('/services');
    await expect(page.locator('.service-card')).toHaveCount(12);
    await expect(page.getByRole('navigation', { name: 'Pagination' })).toBeVisible();
    await page.getByLabel('Practice area').selectOption({ label: 'Mobile Development' });
    await page.getByRole('button', { name: 'Apply filters' }).click();
    await expect(page.locator('.service-card')).toHaveCount(3);
    await page.getByLabel('Keyword').fill('iOS');
    await page.getByRole('button', { name: 'Apply filters' }).click();
    await expect(page.locator('.service-card')).toHaveCount(1);
    await expect(page.getByRole('main').getByRole('link', { name: 'iOS Development' })).toBeVisible();
  });

  test('portfolio listing filters by status and technology', async ({ page }) => {
    await page.goto('/portfolio');
    await expect(page.locator('.project-card')).toHaveCount(9);
    await page.getByLabel('Status').selectOption({ label: 'Proposed concept' });
    await page.getByRole('button', { name: 'Apply filters' }).click();
    await expect(page.locator('.project-card')).toHaveCount(1);
    await expect(page.getByRole('main').getByRole('link', { name: 'HRFlow Mobile' })).toBeVisible();
    await page.goto('/portfolio');
    await page.getByLabel('Technology').selectOption({ label: 'Kubernetes' });
    await page.getByRole('button', { name: 'Apply filters' }).click();
    await expect(page.getByRole('main').getByRole('link', { name: 'Acquia BLT Multisite to AWS EKS' })).toBeVisible();
  });

  test('featured projects and latest insights appear on the home page', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('.paragraph--project-showcase .project-card')).toHaveCount(3);
    await expect(page.locator('.paragraph--text-section .article-card')).toHaveCount(3);
    await expect(page.locator('#capabilities .service-card')).toHaveCount(7);
  });

  test('insights listing is sorted newest first and filterable', async ({ page }) => {
    await page.goto('/insights');
    const dates = await page.locator('.article-card time').evaluateAll((nodes) => nodes.map((n) => n.getAttribute('datetime')));
    expect(dates.length).toBeGreaterThanOrEqual(5);
    expect([...dates].sort().reverse()).toEqual(dates);
    await page.getByLabel('Type').selectOption({ label: 'Guide' });
    await page.getByRole('button', { name: 'Apply filters' }).click();
    await expect(page.locator('.article-card')).toHaveCount(1);
  });

  test('related services and related projects render on service pages', async ({ page }) => {
    await page.goto('/services/ai-engineering/rag-applications');
    await expect(page.getByRole('heading', { name: 'Related projects' })).toBeVisible();
    await expect(page.getByRole('main').getByRole('link', { name: 'HRFlow AI Knowledge Hub' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Related services' })).toBeVisible();
    await expect(page.getByRole('navigation', { name: /AI Engineering services/ }).getByRole('link', { name: 'Retrieval-Augmented Generation (RAG)' })).toHaveAttribute('aria-current', 'page');
  });

  test('technology directory groups technologies by category', async ({ page }) => {
    await page.goto('/technology-stack');
    for (const category of ['Content platforms', 'Languages and frameworks', 'Cloud and infrastructure', 'AI and data', 'Quality and delivery']) {
      await expect(page.getByRole('heading', { level: 3, name: category })).toBeVisible();
    }
  });

  test('site search returns relevant results', async ({ page }) => {
    await page.goto('/search');
    await page.getByLabel('Search the site').fill('pgvector');
    await page.getByRole('button', { name: 'Search' }).click();
    await expect(page.locator('.search-result').first()).toBeVisible();
    await expect(page.locator('.search-results')).toContainText('Knowledge Hub');
    await page.goto('/search?keys=zzzznotaword');
    await expect(page.getByText('No pages match your search.')).toBeVisible();
  });
});
