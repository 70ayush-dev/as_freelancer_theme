# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: visual-pages.spec.ts >> visual: pricing
- Location: Tests/E2E/specs/visual-pages.spec.ts:53:3

# Error details

```
Error: pricing@desktop: 17.801% pixel diff


expect(received).toBeLessThan(expected)

Expected: < 1
Received:   17.800961167338535
```

# Page snapshot

```yaml
- generic [active] [ref=f1e1]:
  - link "Skip to content" [ref=f1e2] [cursor=pointer]:
    - /url: "#main"
  - generic [ref=f1e3]:
    - banner [ref=f1e4]:
      - link "Alex Carter — Home" [ref=f1e5] [cursor=pointer]:
        - /url: /
        - text: AAlex Carter
      - button "Menu" [ref=f1e6]: ☰
      - navigation "Main navigation" [ref=f1e7]:
        - link "Home" [ref=f1e8] [cursor=pointer]:
          - /url: /
        - link "About" [ref=f1e9] [cursor=pointer]:
          - /url: /about
        - link "Services" [ref=f1e10] [cursor=pointer]:
          - /url: /services
        - link "Work" [ref=f1e11] [cursor=pointer]:
          - /url: /portfolio
        - link "Pricing" [ref=f1e12] [cursor=pointer]:
          - /url: /pricing
        - link "Journal" [ref=f1e13] [cursor=pointer]:
          - /url: /blog
        - link "Contact" [ref=f1e14] [cursor=pointer]:
          - /url: /contact
      - button "Toggle dark mode" [ref=f1e15]: ☾
      - link "Hire me" [ref=f1e16] [cursor=pointer]:
        - /url: /contact
    - main [ref=f1e17]:
      - generic [ref=f1e18]:
        - navigation [ref=f1e19]:
          - link "Home" [ref=f1e20] [cursor=pointer]:
            - /url: /
          - text: /Pricing
        - heading "Pricing" [level=1] [ref=f1e22]
        - generic [ref=f1e24]:
          - paragraph [ref=f1e25]: Pricing
          - heading "Simple, honest packages" [level=2] [ref=f1e26]
          - paragraph [ref=f1e28]: Placeholder prices — the freelancer edits these in the backend. No hidden costs, ever.
          - generic [ref=f1e29]:
            - article [ref=f1e30]:
              - heading "Starter" [level=3] [ref=f1e31]
              - paragraph [ref=f1e32]: For landing pages & small sites
              - generic [ref=f1e33]: €490
              - paragraph [ref=f1e34]: one-time
              - list [ref=f1e35]:
                - listitem [ref=f1e36]: 5-page website
                - listitem [ref=f1e37]: Mobile-first design
                - listitem [ref=f1e38]: Contact form
                - listitem [ref=f1e39]: Basic SEO setup
                - listitem [ref=f1e40]: 2 revision rounds
              - link "Start Starter" [ref=f1e41] [cursor=pointer]:
                - /url: /contact
            - article [ref=f1e42]:
              - text: Most popular
              - heading "Business" [level=3] [ref=f1e43]
              - paragraph [ref=f1e44]: For growing companies
              - generic [ref=f1e45]: €1,490
              - paragraph [ref=f1e46]: one-time
              - list [ref=f1e47]:
                - listitem [ref=f1e48]: Up to 15 pages
                - listitem [ref=f1e49]: Custom design system
                - listitem [ref=f1e50]: CMS training session
                - listitem [ref=f1e51]: SEO + speed optimisation
                - listitem [ref=f1e52]: Blog & newsletter
                - listitem [ref=f1e53]: 30 days support
              - link "Start Business" [ref=f1e54] [cursor=pointer]:
                - /url: /contact
            - article [ref=f1e55]:
              - heading "Premium" [level=3] [ref=f1e56]
              - paragraph [ref=f1e57]: Shops & custom builds
              - generic [ref=f1e58]: €2,990
              - paragraph [ref=f1e59]: from
              - list [ref=f1e60]:
                - listitem [ref=f1e61]: E-commerce or custom app
                - listitem [ref=f1e62]: Payments & integrations
                - listitem [ref=f1e63]: Multilingual setup
                - listitem [ref=f1e64]: Analytics dashboard
                - listitem [ref=f1e65]: 90 days priority support
              - link "Start Premium" [ref=f1e66] [cursor=pointer]:
                - /url: /contact
    - contentinfo [ref=f1e67]:
      - generic [ref=f1e68]:
        - paragraph [ref=f1e69]:
          - text: Have an idea?
          - link "Let's talk →" [ref=f1e70] [cursor=pointer]:
            - /url: /contact
        - generic [ref=f1e71]:
          - text: © 2027 Alex Carter — demo content, replace in TYPO3 backend.
          - generic "Footer navigation" [ref=f1e72]:
            - link "Home" [ref=f1e73] [cursor=pointer]:
              - /url: /
            - text: ·
            - link "About" [ref=f1e74] [cursor=pointer]:
              - /url: /about
            - text: ·
            - link "Services" [ref=f1e75] [cursor=pointer]:
              - /url: /services
            - text: ·
            - link "Work" [ref=f1e76] [cursor=pointer]:
              - /url: /portfolio
            - text: ·
            - link "Pricing" [ref=f1e77] [cursor=pointer]:
              - /url: /pricing
            - text: ·
            - link "Journal" [ref=f1e78] [cursor=pointer]:
              - /url: /blog
            - text: ·
            - link "Contact" [ref=f1e79] [cursor=pointer]:
              - /url: /contact
            - text: ·
            - link "Imprint" [ref=f1e80] [cursor=pointer]:
              - /url: /imprint
            - text: ·
            - link "Privacy" [ref=f1e81] [cursor=pointer]:
              - /url: /privacy
            - text: ·
            - link "Article" [ref=f1e82] [cursor=pointer]:
              - /url: /blog/article
          - text: Freelancer Theme for TYPO3
```

# Test source

```ts
  1  | import { test, expect } from '@playwright/test';
  2  | import fs from 'fs';
  3  | import path from 'path';
  4  | import pixelmatch from 'pixelmatch';
  5  | import { PNG } from 'pngjs';
  6  | 
  7  | const REF_ROOT = path.resolve(__dirname, '../../../Build/ReferenceDesign/demo');
  8  | const REF_HTML = `file://${REF_ROOT}/index.html`;
  9  | const TYPO3_HTML_DIR = path.resolve(__dirname, '../../../Build/E2E/typo3-html');
  10 | const ARTIFACTS = path.resolve(__dirname, '../../../Build/E2E/artifacts');
  11 | const SNAPSHOTS = path.resolve(__dirname, '../snapshots');
  12 | 
  13 | const PAGES: { key: string; typo3Path: string; hash: string }[] = [
  14 |   { key: 'home', typo3Path: '/', hash: '#home' },
  15 |   { key: 'about', typo3Path: '/about', hash: '#about' },
  16 |   { key: 'services', typo3Path: '/services', hash: '#services' },
  17 |   { key: 'portfolio', typo3Path: '/portfolio', hash: '#portfolio' },
  18 |   { key: 'pricing', typo3Path: '/pricing', hash: '#pricing' },
  19 |   { key: 'blog', typo3Path: '/blog', hash: '#blog' },
  20 |   { key: 'contact', typo3Path: '/contact', hash: '#contact' },
  21 | ];
  22 | 
  23 | function diffPercent(ref: PNG, act: PNG): number {
  24 |   const width = Math.min(ref.width, act.width);
  25 |   const height = Math.min(ref.height, act.height);
  26 |   const refCrop = new PNG({ width, height });
  27 |   const actCrop = new PNG({ width, height });
  28 |   PNG.bitblt(ref, refCrop, 0, 0, width, height, 0, 0);
  29 |   PNG.bitblt(act, actCrop, 0, 0, width, height, 0, 0);
  30 |   const diff = new PNG({ width, height });
  31 |   const mismatch = pixelmatch(refCrop.data, actCrop.data, diff.data, width, height, {
  32 |     threshold: 0.15,
  33 |     includeAA: false,
  34 |   });
  35 |   return (mismatch / (width * height)) * 100;
  36 | }
  37 | 
  38 | async function captureReference(page: import('@playwright/test').Page, hash: string) {
  39 |   await page.goto(REF_HTML + hash);
  40 |   await page.waitForFunction((h) => {
  41 |     const id = 'page-' + h.replace('#', '');
  42 |     const el = document.getElementById(id);
  43 |     return el?.classList.contains('on');
  44 |   }, hash);
  45 |   await page.addStyleTag({
  46 |     content: '#cursor,.toast{display:none!important}',
  47 |   });
  48 |   await page.waitForTimeout(300);
  49 |   return page.locator('main').screenshot({ animations: 'disabled' });
  50 | }
  51 | 
  52 | for (const pageDef of PAGES) {
  53 |   test(`visual: ${pageDef.key}`, async ({ page }, testInfo) => {
  54 |     fs.mkdirSync(ARTIFACTS, { recursive: true });
  55 |   fs.mkdirSync(SNAPSHOTS, { recursive: true });
  56 |     const vp = testInfo.project.name.replace('visual-', '');
  57 |     const refBuf = await captureReference(page, pageDef.hash);
  58 |     const typo3File = path.join(TYPO3_HTML_DIR, `${pageDef.key}.html`);
  59 |     await page.goto(`file://${typo3File}`);
  60 |     await page.emulateMedia({ reducedMotion: 'reduce' });
  61 |     await page.addStyleTag({
  62 |       content: '.lang-switch{display:none!important}#cursor{display:none!important}',
  63 |     });
  64 |     await page.locator('main').waitFor({ state: 'visible' });
  65 |     await page.waitForTimeout(400);
  66 |     const actBuf = await page.locator('main').screenshot({ animations: 'disabled' });
  67 | 
  68 |     const refPath = path.join(ARTIFACTS, `${pageDef.key}-${vp}-reference.png`);
  69 |     const actPath = path.join(ARTIFACTS, `${pageDef.key}-${vp}-typo3.png`);
  70 |     fs.writeFileSync(refPath, refBuf);
  71 |     fs.writeFileSync(actPath, actBuf);
  72 | 
  73 |     const refPng = PNG.sync.read(refBuf);
  74 |     const actPng = PNG.sync.read(actBuf);
  75 |     const pct = diffPercent(refPng, actPng);
  76 |     const reportLine = `${pageDef.key}@${vp}: ${pct.toFixed(3)}% pixel diff\n`;
  77 |     fs.appendFileSync(path.join(ARTIFACTS, 'diff-report.txt'), reportLine);
  78 | 
> 79 |     expect(pct, reportLine).toBeLessThan(1.0);
     |                             ^ Error: pricing@desktop: 17.801% pixel diff
  80 |   });
  81 | }
```