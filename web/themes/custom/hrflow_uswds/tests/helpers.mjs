import { readFileSync } from 'node:fs';
import { execSync } from 'node:child_process';

const root = new URL('../../../../../', import.meta.url);
export const pages = JSON.parse(readFileSync(new URL('seed/pages.json', root), 'utf8'))
  .map((page) => ({ ...page, path: page.path === '/home' ? '/' : page.path }));

/** Runs the steps only in the named Playwright projects. */
export const only = (test, ...projects) => test.beforeEach(({}, info) => {
  test.skip(!projects.includes(info.project.name), `Runs in ${projects.join(', ')} only`);
});

/**
 * Returns a new one-time admin login URL from Drush (requires DDEV on the host).
 * Set HRFLOW_PROJECT_DIR to test a different DDEV project than this checkout.
 */
export function loginUrl(baseURL) {
  const cwd = process.env.HRFLOW_PROJECT_DIR || new URL('.', root).pathname;
  return execSync(`ddev drush user:login --uri=${baseURL} --no-browser`, { cwd, encoding: 'utf8' }).trim();
}

/** Collects console errors and uncaught exceptions for a page. */
export function watchErrors(page) {
  const errors = [];
  page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));
  page.on('pageerror', (error) => errors.push(error.message));
  return errors;
}
