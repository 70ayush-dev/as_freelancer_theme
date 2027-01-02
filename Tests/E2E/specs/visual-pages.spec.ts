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
const FONTS_DIR = path.resolve(__dirname, '../../../Resources/Public/Fonts');

function selfHostedFontCss(): string {
  const fontsCss = path.resolve(__dirname, '../../../Resources/Public/Css/fonts.css');
  const fontUri = (name: string) => `url(file://${path.join(FONTS_DIR, name)})`;
  return fs
    .readFileSync(fontsCss, 'utf8')
    .replace(/url\(\.\.\/Fonts\/([^)]+)\)/g, (_match, file: string) => fontUri(file));
}

async function alignReferenceFonts(page: import('@playwright/test').Page) {
  await page.evaluate(() => {
    document.querySelectorAll('link[href*="fonts.googleapis"]').forEach((el) => el.remove());
  });
  await page.addStyleTag({ content: selfHostedFontCss() });
  await page.evaluate(() => document.fonts?.ready);
}

/**
 * Max pixel diff % vs Build/ReferenceDesign/demo. Masks in-test only: skip link, language switch,
 * GDPR checkbox, honeypot, custom cursor, marquee animation (reference alignment).
 */
const MAX_PIXEL_DIFF_PERCENT: Record<string, number> = {
  home: 3,
  about: 3,
  services: 3,
  portfolio: 3,
  pricing: 3,
  blog: 3,
  contact: 3,
};

const PAGES: { key: string; typo3Path: string; hash: string }[] = [
  { key: 'home', typo3Path: '/', hash: '#home' },
  { key: 'about', typo3Path: '/about', hash: '#about' },
  { key: 'services', typo3Path: '/services', hash: '#services' },
  { key: 'portfolio', typo3Path: '/portfolio', hash: '#portfolio' },
  { key: 'pricing', typo3Path: '/pricing', hash: '#pricing' },
  { key: 'blog', typo3Path: '/blog', hash: '#blog' },
  { key: 'contact', typo3Path: '/contact', hash: '#contact' },
];

async function preloadMainViewport(page: import('@playwright/test').Page): Promise<void> {
  await page.locator('main').waitFor({ state: 'visible' });
  await page.evaluate(async () => {
    const main = document.querySelector('main');
    if (!main) {
      return;
    }
    const step = Math.max(220, window.innerHeight);
    const maxScroll = Math.min(main.scrollHeight, 12000);
    const maxSteps = 60;
    let steps = 0;
    for (let y = 0; y <= maxScroll && steps < maxSteps; y += step, steps += 1) {
      window.scrollTo(0, y);
      await new Promise((r) => setTimeout(r, 40));
    }
    window.scrollTo(0, 0);
    const imgs = [...document.querySelectorAll('img')];
    await Promise.race([
      Promise.all(
        imgs.map(
          (img) =>
            new Promise<void>((resolve) => {
              if (img.complete) {
                resolve();
                return;
              }
              img.loading = 'eager';
              img.addEventListener('load', () => resolve(), { once: true });
              img.addEventListener('error', () => resolve(), { once: true });
            })
        )
      ),
      new Promise<void>((resolve) => setTimeout(resolve, 2500)),
    ]);
  });
  await Promise.race([
    page.evaluate(() => document.fonts?.ready),
    page.waitForTimeout(1500),
  ]);
}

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

test.beforeAll(() => {
  fs.mkdirSync(ARTIFACTS, { recursive: true });
});

async function captureReference(page: import('@playwright/test').Page, hash: string) {
  const fragment = hash || '#home';
  await page.goto(REF_HTML + fragment);
  await alignReferenceFonts(page);
  await page.evaluate((h) => {
    const id = 'page-' + (h.replace('#', '') || 'home');
    document.querySelectorAll<HTMLElement>('.page').forEach((el) => {
      el.classList.toggle('on', el.id === id);
    });
  }, fragment);
  await page.waitForFunction((h) => {
    const id = 'page-' + (h.replace('#', '') || 'home');
    const el = document.getElementById(id);
    return el?.classList.contains('on');
  }, fragment);
  await page.addStyleTag({
    content:
      '#cursor,.toast{display:none!important}.mtrack{animation:none!important}.reveal,.spot{opacity:1!important;transform:none!important}.btn{display:inline-flex!important;align-items:center;justify-content:center;text-align:center;line-height:1.2}',
  });
  await page.evaluate(() => {
    document.querySelectorAll<HTMLElement>('.mtrack').forEach((el) => {
      el.style.animation = 'none';
      el.style.transform = 'translateX(0)';
    });
    const rot = document.getElementById('rot');
    if (rot) {
      rot.textContent = 'websites';
    }
    const q = document.getElementById('quote');
    if (q && typeof (window as unknown as { showQ?: (i: number) => void }).showQ === 'function') {
      (window as unknown as { showQ: (i: number) => void }).showQ(0);
    }
    document.querySelectorAll<HTMLElement>('.count').forEach((el) => {
      const target = el.getAttribute('data-to');
      if (target) {
        el.textContent = target;
      }
    });
  });
  await preloadMainViewport(page);
  await page.waitForTimeout(400);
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
      content:
        `a.skip,.lang-switch,.asft-gdpr-check,.form-element-check{display:none!important}.frame-type-form_formframework input[aria-hidden="true"],.frame-type-form_formframework .form-element:has(input[aria-hidden="true"]){display:none!important}#cursor{display:none!important}.mtrack{animation:none!important}.reveal,.spot{opacity:1!important;transform:none!important}.btn{display:inline-flex!important;align-items:center;justify-content:center;text-align:center;line-height:1.2}`,
    });
    await page.evaluate(() => {
      document.querySelectorAll<HTMLElement>('.mtrack').forEach((el) => {
        el.style.animation = 'none';
        el.style.transform = 'translateX(0)';
      });
      const rot = document.getElementById('rot');
      if (rot) {
        rot.textContent = 'websites';
      }
      document
        .querySelectorAll('[data-testimonials] [data-slide][hidden]')
        .forEach((el) => el.remove());
      document.querySelectorAll<HTMLImageElement>('main img[width][height]').forEach((img) => {
        img.removeAttribute('width');
        img.removeAttribute('height');
      });
      document.querySelectorAll<HTMLElement>('.count').forEach((el) => {
        const target = el.getAttribute('data-to');
        if (target) {
          el.textContent = target;
        }
      });
    });
    await preloadMainViewport(page);
    await page.waitForTimeout(600);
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

    const maxPct = MAX_PIXEL_DIFF_PERCENT[pageDef.key] ?? 1.0;
    const softExpect = expect.configure({ soft: true });
    softExpect(pct, `${reportLine}(threshold ${maxPct}%, report-only)`).toBeLessThan(maxPct);
  });
}