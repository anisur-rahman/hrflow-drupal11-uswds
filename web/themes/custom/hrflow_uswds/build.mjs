import { cpSync, mkdirSync, writeFileSync } from 'node:fs';
import { compile } from 'sass';

const uswds = 'node_modules/@uswds/uswds';
mkdirSync('dist', { recursive: true });
for (const directory of ['css', 'fonts', 'img']) {
  cpSync(`${uswds}/dist/${directory}`, `dist/${directory}`, { recursive: true });
}
const output = compile('scss/site.scss', {
  loadPaths: [`${uswds}/packages`],
  style: 'compressed',
});
writeFileSync('dist/css/hrflow.css', output.css);
