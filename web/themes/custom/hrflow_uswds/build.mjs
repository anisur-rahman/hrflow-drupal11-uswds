// Compiles the USWDS-based theme stylesheet and copies the USWDS assets it references.
//   npm run build        compressed production build
//   npm run build:dev    expanded output with source maps
import { cpSync, mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { compile } from 'sass';

const dev = process.argv.includes('--dev');
const uswds = 'node_modules/@uswds/uswds';

rmSync('dist', { recursive: true, force: true });
mkdirSync('dist/css', { recursive: true });
// Public Sans is the only typeface the settings enable.
cpSync(`${uswds}/dist/fonts/public-sans`, 'dist/fonts/public-sans', { recursive: true });
cpSync(`${uswds}/dist/img`, 'dist/img', { recursive: true });

const output = compile('scss/site.scss', {
  loadPaths: [`${uswds}/packages`],
  style: dev ? 'expanded' : 'compressed',
  sourceMap: dev,
  sourceMapIncludeSources: dev,
  quietDeps: true,
});
let css = output.css;
if (dev && output.sourceMap) {
  writeFileSync('dist/css/hrflow.css.map', JSON.stringify(output.sourceMap));
  css += '\n/*# sourceMappingURL=hrflow.css.map */';
}
writeFileSync('dist/css/hrflow.css', css);
console.log(`dist/css/hrflow.css: ${(Buffer.byteLength(css) / 1024).toFixed(1)} KiB`);
