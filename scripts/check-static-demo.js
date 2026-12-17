const fs = require('node:fs');
const path = require('node:path');
const docs = path.join(__dirname, '..', 'docs');
const pages = fs.readdirSync(docs).filter(file => file.endsWith('.html'));
const missing = [];

for (const page of pages) {
  const source = fs.readFileSync(path.join(docs, page), 'utf8');
  if (!source.includes('demo.js')) missing.push(`${page}: missing demo script`);
  for (const match of source.matchAll(/(?:href|src)="([^"]+)"/g)) {
    const url = match[1];
    if (/^(https?:|mailto:|#|javascript:)/i.test(url)) continue;
    const relative = decodeURIComponent(url.split(/[?#]/, 1)[0]);
    const target = relative.startsWith('assets/') ? path.join(__dirname, '..', relative) : path.join(docs, relative);
    if (relative && !fs.existsSync(target)) missing.push(`${page}: missing ${url}`);
  }
}

if (pages.some(page => !['.html'].includes(path.extname(page)))) missing.push('Unexpected published file type');
if (missing.length) {
  console.error(missing.join('\n'));
  process.exitCode = 1;
} else {
  console.log(`Static demo check passed for ${pages.length} HTML pages and local links.`);
}
