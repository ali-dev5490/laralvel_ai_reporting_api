import { chromium } from 'playwright';
import { spawn } from 'node:child_process';
import { mkdir } from 'node:fs/promises';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const outDir = path.join(root, 'docs/screenshots');
await mkdir(outDir, { recursive: true });

const server = spawn('php', ['-S', '127.0.0.1:8791', '-t', 'demo/public'], { cwd: root, stdio: 'ignore' });
await new Promise((r) => setTimeout(r, 500));

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });

const pages = [
  ['01-ask-report.png', '/index.html'],
  ['02-schema-explorer.png', '/schema.html'],
  ['03-admin-rules.png', '/rules.html'],
  ['04-schedules.png', '/schedules.html'],
  ['05-protected-data.png', '/security.html'],
  ['06-scheduled-email.png', '/email.html'],
];

for (const [file, route] of pages) {
  await page.goto(`http://127.0.0.1:8791${route}`);
  await page.waitForTimeout(400);
  await page.screenshot({ path: path.join(outDir, file) });
}

await browser.close();
server.kill();

console.log('Screenshots saved to', outDir);