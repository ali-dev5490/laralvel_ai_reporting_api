import { chromium } from 'playwright';
import { spawn, execSync } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const outDir = path.join(root, 'docs/screenshots');
await mkdir(outDir, { recursive: true });

const demoDb = path.join(root, 'workbench/database/demo.sqlite');
const demoEnv = {
  ...process.env,
  APP_ENV: 'local',
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: demoDb,
  CACHE_STORE: 'array',
  CACHE_DRIVER: 'array',
};
const tb = (args) =>
  execSync(`php vendor/bin/testbench ${args}`, { cwd: root, stdio: 'inherit', env: demoEnv });

execSync(`touch ${demoDb}`, { cwd: root, stdio: 'inherit' });
tb('package:discover --ansi');
tb("migrate:fresh --seed --seeder='Workbench\\Database\\Seeders\\DatabaseSeeder' --no-interaction");
tb('ai-reports:scan --no-interaction');

const server = spawn(
  'php',
  ['vendor/bin/testbench', 'serve', '--host=127.0.0.1', '--port=8791'],
  { cwd: root, stdio: 'ignore', env: demoEnv },
);
await new Promise((r) => setTimeout(r, 3000));

const pages = [
  ['10-sales-overview.png', '/reports/sales-overview'],
  ['11-daily-revenue.png', '/reports/daily-revenue'],
  ['12-weekly-revenue.png', '/reports/weekly-revenue'],
  ['13-monthly-revenue.png', '/reports/monthly-revenue'],
  ['14-yoy-revenue.png', '/reports/yoy-revenue'],
  ['15-top-products.png', '/reports/top-products'],
  ['16-category-share.png', '/reports/category-share'],
  ['17-brand-performance.png', '/reports/brands'],
  ['18-regional-sales.png', '/reports/regions'],
  ['19-customer-mix.png', '/reports/customers'],
  ['20-customer-ltv.png', '/reports/ltv'],
  ['21-cohort-retention.png', '/reports/cohorts'],
  ['22-order-status.png', '/reports/order-status'],
  ['23-order-heatmap.png', '/reports/heatmap'],
  ['24-payment-methods.png', '/reports/payments'],
  ['25-refunds-trend.png', '/reports/refunds'],
  ['26-coupon-performance.png', '/reports/coupons'],
  ['27-inventory-low-stock.png', '/reports/inventory'],
  ['28-checkout-funnel.png', '/reports/funnel'],
  ['29-review-ratings.png', '/reports/reviews'],
  ['30-shipping-performance.png', '/reports/shipping'],
  ['31-annual-report.png', '/reports/annual'],
  ['32-weekly-report.png', '/reports/weekly'],
  ['02-schema-explorer.png', '/schema'],
  ['03-admin-rules.png', '/rules'],
  ['04-schedules.png', '/schedules'],
  ['05-protected-data.png', '/security'],
  ['06-scheduled-email.png', '/email'],
  ['09-dark-hero.png', '/reports/sales-overview?theme=dark'],
];

const onlyPrefixes = process.env.ONLY_SCREENSHOTS?.split(',').map((s) => s.trim()).filter(Boolean) ?? [];
const pageList =
  onlyPrefixes.length > 0
    ? pages.filter(([file]) => onlyPrefixes.some((prefix) => file.startsWith(prefix)))
    : pages;

const browser = await chromium.launch();
const isReport = (file) => /^1\d-/.test(file) || /^2\d-/.test(file) || /^3[0-2]-/.test(file);
for (const [file, route] of pageList) {
  const themes = isReport(file) ? ['light', 'dark'] : ['light'];
  for (const theme of themes) {
    const themeSuffix = theme === 'dark' ? '-dark' : '';
    const url =
      theme === 'dark'
        ? `http://127.0.0.1:8791${route}${route.includes('?') ? '&' : '?'}theme=dark`
        : `http://127.0.0.1:8791${route}`;
    for (const scale of file.includes('@2x') ? [2] : [1, 2]) {
      const base = file.replace('.png', `${themeSuffix}.png`);
      const name = scale === 2 && !base.includes('@2x') ? base.replace('.png', '@2x.png') : base;
      const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: scale });
      await page.goto(url, { waitUntil: 'networkidle' });
      await page.waitForTimeout(900);
      await page.screenshot({ path: path.join(outDir, name) });
      await page.close();
    }
  }
}

const coverHtml = path.join(outDir, '_cover.html');
await writeFile(coverHtml, `<!doctype html><body style="margin:0;font-family:Inter,system-ui;background:linear-gradient(135deg,#1e1b4b,#312e81);color:#fff;padding:40px;min-height:900px"><h1 style="font-size:46px;margin:0">Laravel AI Reports</h1><p style="font-size:20px;opacity:.9">E-commerce analytics · natural-language → GraphQL → charts</p><p style="color:#c7d2fe">Muhammad JABIR · Portfolio package</p><div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:24px;max-width:1500px"><img src="10-sales-overview.png" style="width:100%;border-radius:14px"/><img src="05-protected-data.png" style="width:100%;border-radius:14px"/><img src="16-category-share.png" style="width:100%;border-radius:14px"/><img src="06-scheduled-email.png" style="width:100%;border-radius:14px"/></div></body>`);
const cover = await browser.newPage({ viewport: { width: 1600, height: 900 }, deviceScaleFactor: 2 });
await cover.goto('file://' + coverHtml);
await cover.screenshot({ path: path.join(outDir, '00-portfolio-cover@2x.png') });
await cover.close();

await browser.close();
server.kill();
console.log('Screenshots captured');