import { chromium } from 'playwright';
import { execSync } from 'node:child_process';
import { writeFile } from 'node:fs/promises';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const outDir = path.join(root, 'docs/screenshots');

const output = execSync('php -d memory_limit=512M vendor/bin/pest --ci --colors=never', {
  cwd: root,
  encoding: 'utf8',
});

const lines = output.split('\n').map((line) => {
  if (/^\s*Tests:/.test(line) || /^\s*Duration:/.test(line)) return `<span class="summary">${escape(line)}</span>`;
  if (/\bPASS\b/.test(line)) return `<span class="pass">${escape(line)}</span>`;
  if (line.includes('✓')) return `<span class="ok">${escape(line)}</span>`;
  if (/\bFAIL\b/.test(line)) return `<span class="fail">${escape(line)}</span>`;
  return escape(line);
});

function escape(s) {
  return s.replace(/&/g, '&amp;').replace(/</g, '&lt;');
}

const htmlPath = path.join(outDir, '_terminal.html');
await writeFile(htmlPath, `<!doctype html><html><head><style>
body{margin:0;background:#0f172a;padding:40px;font-family:ui-monospace,Menlo,monospace}
.window{max-width:1320px;margin:0 auto;border-radius:16px;overflow:hidden;box-shadow:0 25px 50px rgba(0,0,0,.45);border:1px solid #334155}
.titlebar{background:#1e293b;padding:12px 16px;color:#94a3b8;font-size:13px;display:flex;gap:8px;align-items:center}
.dot{width:12px;height:12px;border-radius:50%}.r{background:#ef4444}.y{background:#f59e0b}.g{background:#22c55e}
.body{background:#020617;color:#cbd5e1;padding:20px 24px;font-size:13px;line-height:1.55;white-space:pre-wrap}
.pass{color:#86efac}.ok{color:#4ade80}.fail{color:#fca5a5}.summary{color:#f8fafc;font-weight:700;font-size:15px;display:block;margin-top:8px}
</style></head><body><div class="window"><div class="titlebar"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span style="margin-left:8px">workspace — php vendor/bin/pest --ci --colors=never</span></div><div class="body">${lines.join('\n')}</div></div></body></html>`);

const browser = await chromium.launch();
for (const [file, scale] of [['07-tests-terminal.png', 1], ['07-tests-terminal@2x.png', 2]]) {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: scale });
  await page.goto('file://' + htmlPath);
  await page.screenshot({ path: path.join(outDir, file) });
  await page.close();
}
await browser.close();
console.log('Terminal screenshot updated');