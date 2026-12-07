const { mkdirSync, readFileSync, readdirSync, writeFileSync } = require('node:fs');
const { basename, join, resolve } = require('node:path');
const obfuscator = require('javascript-obfuscator');

const root = resolve(__dirname, '..');
const sourceDirectory = join(root, 'src', 'browser');
const publicDirectory = join(root, 'public', 'assets', 'js');
const files = readdirSync(sourceDirectory).filter(file => file.endsWith('.js')).sort();

const assets = files.map(file => {
  const name = basename(file, '.js');
  const source = readFileSync(join(sourceDirectory, file), 'utf8');
  const code = file === 'app.js' ? source : '(() => {\n' + source + '\n})();';
  const result = obfuscator.obfuscate(code, {
    target: 'browser-no-eval',
    seed: 24,
    compact: true,
    identifierNamesGenerator: 'mangled',
    identifiersPrefix: 'sv_' + name.replaceAll('-', '_') + '_',
    renameGlobals: false,
    renameProperties: false,
    sourceMap: false,
    stringArray: true,
    stringArrayEncoding: ['base64'],
    stringArrayThreshold: 0.55,
    controlFlowFlattening: false,
    deadCodeInjection: false,
    selfDefending: false,
  });
  return [file, result.getObfuscatedCode()];
});

mkdirSync(publicDirectory, { recursive: true });
for (const [file, code] of assets) {
  writeFileSync(join(publicDirectory, file), code + '\n');
}
console.log('Built ' + assets.length + ' obfuscated browser assets.');
