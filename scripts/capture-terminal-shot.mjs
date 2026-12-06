import { chromium } from 'playwright';
import { readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const output = await readFile('/tmp/pest-output.txt', 'utf8').catch(() => 'pest output missing');
const htmlPath = path.join(root, 'docs/screenshots/_terminal.html');
const escaped = output.replace(/&/g, '&amp;').replace(/</g, '&lt;');
await writeFile(
  htmlPath,
  `<!doctype html><body style="margin:0;background:#0b1220;color:#d1fae5;font:14px/1.45 ui-monospace,Menlo,monospace;padding:24px;white-space:pre-wrap">${escaped}</body>`
);

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
await page.goto('file://' + htmlPath);
await page.screenshot({ path: path.join(root, 'docs/screenshots/07-tests-terminal.png') });
await browser.close();
console.log('Saved terminal screenshot');