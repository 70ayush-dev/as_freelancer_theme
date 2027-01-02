import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';

const TYPO3_HTML_DIR = path.resolve(__dirname, '../../../Build/E2E/typo3-html');
const MANIFEST = path.resolve(__dirname, '../../../Build/E2E/page-manifest.json');

type PageCase = { id: string; path: string; status: number };

function loadCases(): PageCase[] {
  if (!fs.existsSync(MANIFEST)) {
    throw new Error('Missing page-manifest.json — run npm run e2e:prepare');
  }
  return JSON.parse(fs.readFileSync(MANIFEST, 'utf8')) as PageCase[];
}

async function preparePage(page: import('@playwright/test').Page) {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.addStyleTag({
    content:
      '#cursor,.toast{display:none!important}.mtrack{animation:none!important}.reveal,.spot{opacity:1!important;transform:none!important}',
  });
}

const pageCases: PageCase[] = fs.existsSync(MANIFEST) ? loadCases() : [];

test.describe('header clearance', () => {
  for (const pageCase of pageCases) {
    test(`${pageCase.id}`, async ({ page }) => {
      const htmlFile = path.join(TYPO3_HTML_DIR, `${pageCase.id}.html`);
      if (!fs.existsSync(htmlFile)) {
        test.skip(true, `missing snapshot ${pageCase.id}.html`);
      }
      await page.goto(`file://${htmlFile}`);
      await preparePage(page);
      const result = await page.evaluate(() => {
        const header = document.querySelector('header.site-header');
        const main = document.querySelector('main');
        if (!header || !main) {
          return { ok: false, reason: 'missing header or main' };
        }
        const h1 = main.querySelector('h1');
        if (!h1) {
          return { ok: false, reason: 'no h1 in main' };
        }
        const navBottom = header.getBoundingClientRect().bottom;
        const h1Top = h1.getBoundingClientRect().top;
        return {
          ok: h1Top >= navBottom - 1,
          navBottom,
          h1Top,
          id: h1.textContent?.slice(0, 80) ?? '',
        };
      });
      expect(result.ok, JSON.stringify(result)).toBeTruthy();
    });
  }
});