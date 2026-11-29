import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests',
  use: {
    baseURL: process.env.HRFLOW_BASE_URL || 'https://hrflow-drupal11.ddev.site',
    ignoreHTTPSErrors: !process.env.HRFLOW_BASE_URL,
  },
});
