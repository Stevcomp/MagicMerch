const fs = require('node:fs');
const path = require('node:path');

function phpFiles(dir) {
  return fs.readdirSync(dir, { withFileTypes: true }).flatMap(entry => {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory() && !['.git', 'docs', 'assets'].includes(entry.name)) return phpFiles(full);
    return entry.isFile() && entry.name.endsWith('.php') ? [full] : [];
  });
}

const issues = [];
for (const file of phpFiles(path.join(__dirname, '..'))) {
  const source = fs.readFileSync(file, 'utf8');
  if (/REQUEST_METHOD['"]\]\s*===?\s*['"]POST/.test(source) && !source.includes('exigirCsrf()')) {
    issues.push(`${path.relative(process.cwd(), file)}: POST handler missing exigirCsrf()`);
  }
  for (const form of source.matchAll(/<form\b[^>]*method=["']post["'][^>]*>([\s\S]*?)<\/form>/gi)) {
    if (!form[1].includes('csrf_token')) issues.push(`${path.relative(process.cwd(), file)}: POST form missing csrf_token`);
  }
}

if (issues.length) {
  console.error(issues.join('\n'));
  process.exitCode = 1;
} else {
  console.log('Static CSRF coverage check passed.');
}
