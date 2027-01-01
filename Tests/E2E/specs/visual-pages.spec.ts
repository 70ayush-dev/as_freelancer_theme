import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import pixelmatch from 'pixelmatch';
import { PNG } from 'pngjs';

const REF_ROOT = path.resolve(__dirname, '../../../Build/ReferenceDesign/demo');
const REF_HTML = `file://${REF_ROOT}/index.html`;
const TYPO3_HTML_DIR = path.resolve(__dirname, '../../../Build/E2E/typo3-html');
const ARTIFACTS = path.resolve(__dirname, '../../../Build/E2E/artifacts');
const SNAPSHOTS = path.resolve(__dirname, '../snapshots');

const PAGES: { key: string; typo3Path: string; hash: string }[] = [
  { key: 'home', typo3Path: '/', hash: '#home' },
  { key: 'about', typo3Path: '/about', hash: '#about' },
  { key: 'services', typo3Path: '/services', hash: '#services' },
  { key: 'portfolio', typo3Path: '/portfolio', hash: '#portfolio' },
  { key: 'pricing', typo3Path: '/pricing', hash: '#pricing' },
  { key: 'blog', typo3Path: '/blog', hash: '#blog' },
  { key: 'contact', typo3Path: '/contact', hash: '#contact' },
];

function diffPercent(ref: PNG, act: PNG): number {
  const width = Math.min(ref.width, act.width);
  const height = Math.min(ref.height, act.height);
  const refCrop = new PNG({ width, height });
  const actCrop = new PNG({ width, height });
  PNG.bitblt(ref, refCrop, 0, 0, width, height, 0, 0);
  PNG.bitblt(act, actCrop, 0, 0, width, height, 0, 0);
  const diff = new PNG({ width, height });
  const mismatch = pixelmatch(refCrop.data, actCrop.data, diff.data, width, height, {
    threshold: 0.15,
    includeAA: false,
  });
  return (mismatch / (width * height)) * 100;
}

async function captureReference(page: import('@playwright/test').Page, hash: string) {
  await page.goto(REF_HTML + hash);
  await page.waitForFunction((h) => {
    const id = 'page-' + h.replace('#', '');
    const el = document.getElementById(id);
    return el?.classList.contains('on');
  }, hash);
  await page.addStyleTag({
    content: '#cursor,.toast{display:none!important}',
  });
  await page.waitForTimeout(300);
  return page.locator('main').screenshot({ animations: 'disabled' });
}

for (const pageDef of PAGES) {
  test(`visual: ${pageDef.key}`, async ({ page }, testInfo) => {
    fs.mkdirSync(ARTIFACTS, { recursive: true });
  fs.mkdirSync(SNAPSHOTS, { recursive: true });
    const vp = testInfo.project.name.replace('visual-', '');
    const refBuf = await captureReference(page, pageDef.hash);
    const typo3File = path.join(TYPO3_HTML_DIR, `${pageDef.key}.html`);
    await page.goto(`file://${typo3File}`);
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.addStyleTag({
      content: '.lang-switch{display:none!important}#cursor{display:none!important}',
    });
    await page.locator('main').waitFor({ state: 'visible' });
    await page.waitForTimeout(400);
    const actBuf = await page.locator('main').screenshot({ animations: 'disabled' });

    const refPath = path.join(ARTIFACTS, `${pageDef.key}-${vp}-reference.png`);
    const actPath = path.join(ARTIFACTS, `${pageDef.key}-${vp}-typo3.png`);
    fs.writeFileSync(refPath, refBuf);
    fs.writeFileSync(actPath, actBuf);

    const refPng = PNG.sync.read(refBuf);
    const actPng = PNG.sync.read(actBuf);
    const pct = diffPercent(refPng, actPng);
    const reportLine = `${pageDef.key}@${vp}: ${pct.toFixed(3)}% pixel diff\n`;
    fs.appendFileSync(path.join(ARTIFACTS, 'diff-report.txt'), reportLine);

    expect(pct, reportLine).toBeLessThan(1.0);
  });
}