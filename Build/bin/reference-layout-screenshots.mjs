import { chromium } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const workspace = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const out = path.join(workspace, 'Build/E2E/reference-layout-compare');
fs.mkdirSync(out, { recursive: true });

const pages = [
  { key: 'home', ref: 'file://' + path.join(workspace, 'Build/ReferenceDesign/demo/index.html') + '#home', live: 'home.html' },
  { key: 'about', ref: 'file://' + path.join(workspace, 'Build/ReferenceDesign/demo/index.html') + '#about', live: 'about.html' },
  { key: 'services', ref: 'file://' + path.join(workspace, 'Build/ReferenceDesign/demo/index.html') + '#services', live: 'services.html' },
  { key: 'portfolio', ref: 'file://' + path.join(workspace, 'Build/ReferenceDesign/demo/index.html') + '#portfolio', live: 'portfolio.html' },
  { key: 'pricing', ref: 'file://' + path.join(workspace, 'Build/ReferenceDesign/demo/index.html') + '#pricing', live: 'pricing.html' },
  { key: 'blog', ref: 'file://' + path.join(workspace, 'Build/ReferenceDesign/demo/index.html') + '#blog', live: 'blog.html' },
  { key: 'contact', ref: 'file://' + path.join(workspace, 'Build/ReferenceDesign/demo/index.html') + '#contact', live: 'contact.html' },
];

const htmlDir = path.join(workspace, 'Build/E2E/typo3-html');

const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
const page = await context.newPage();

for (const p of pages) {
  await page.goto(p.ref, { waitUntil: 'networkidle' });
  await page.waitForTimeout(400);
  await page.screenshot({ path: path.join(out, `${p.key}-reference.png`), fullPage: true });
  const livePath = path.join(htmlDir, p.live);
  if (fs.existsSync(livePath)) {
    await page.goto('file://' + livePath, { waitUntil: 'load' });
    await page.waitForTimeout(400);
    await page.screenshot({ path: path.join(out, `${p.key}-live.png`), fullPage: true });
  }
}

await browser.close();
console.log('Screenshots in', out);