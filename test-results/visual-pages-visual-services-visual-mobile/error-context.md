# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: visual-pages.spec.ts >> visual: services
- Location: Tests/E2E/specs/visual-pages.spec.ts:53:3

# Error details

```
Error: services@mobile: 11.463% pixel diff


expect(received).toBeLessThan(expected)

Expected: < 1
Received:   11.462969160548859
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
          - text: /Services
        - heading "Services" [level=1] [ref=f1e22]
        - generic [ref=f1e24]:
          - paragraph [ref=f1e25]: Services
          - heading "Everything your website needs to grow" [level=2] [ref=f1e26]
          - generic [ref=f1e27]:
            - article [ref=f1e28]:
              - generic [ref=f1e29]: "01"
              - heading "Web Design" [level=3] [ref=f1e30]
              - paragraph [ref=f1e31]: Modern, conversion-focused websites designed around your brand and your customers.
              - generic [ref=f1e32]: UI/UXFigmaResponsive
            - article [ref=f1e33]:
              - generic [ref=f1e34]: "02"
              - heading "TYPO3 Development" [level=3] [ref=f1e35]
              - paragraph [ref=f1e36]: Fast, secure TYPO3 builds — custom extensions, content elements and clean Fluid templates.
              - generic [ref=f1e37]: TYPO3 v12–v14PHPExtbase
            - article [ref=f1e38]:
              - generic [ref=f1e39]: "03"
              - heading "E-commerce" [level=3] [ref=f1e40]
              - paragraph [ref=f1e41]: "Shops that sell: product pages, checkout and payments tuned for conversion."
              - generic [ref=f1e42]: ShopPaymentsCRO
            - article [ref=f1e43]:
              - generic [ref=f1e44]: "04"
              - heading "Branding" [level=3] [ref=f1e45]
              - paragraph [ref=f1e46]: Logos and visual identities that make small businesses look established.
              - generic [ref=f1e47]: LogoIdentityGuidelines
            - article [ref=f1e48]:
              - generic [ref=f1e49]: "05"
              - heading "SEO & Speed" [level=3] [ref=f1e50]
              - paragraph [ref=f1e51]: Technical SEO, Core Web Vitals and accessibility so Google — and people — love your site.
              - generic [ref=f1e52]: SEOCWVA11y
            - article [ref=f1e53]:
              - generic [ref=f1e54]: "06"
              - heading "Care & Support" [level=3] [ref=f1e55]
              - paragraph [ref=f1e56]: Updates, backups, monitoring and small improvements, handled for you monthly.
              - generic [ref=f1e57]: MaintenanceSecuritySupport
        - generic [ref=f1e59]:
          - heading "Questions, answered" [level=2] [ref=f1e60]
          - generic [ref=f1e61]:
            - generic [ref=f1e62]:
              - button "How long does a website take?" [ref=f1e63]: How long does a website take?+
              - paragraph [ref=f1e66]: Most business sites launch in 2–4 weeks. Shops and custom builds take 4–8 weeks depending on scope.
            - generic [ref=f1e67]:
              - button "Do you work remotely?" [ref=f1e68]: Do you work remotely?+
              - paragraph [ref=f1e71]: Yes — clients across Europe and beyond, with video calls in English or German.
            - generic [ref=f1e72]:
              - button "Can I edit the site myself?" [ref=f1e73]: Can I edit the site myself?+
              - paragraph [ref=f1e76]: Absolutely. You get a CMS training session and simple editing blocks for every section.
            - generic [ref=f1e77]:
              - button "What do you need to start?" [ref=f1e78]: What do you need to start?+
              - paragraph [ref=f1e81]: A short call, your logo/content if you have it, and 50% deposit. I handle the rest.
    - contentinfo [ref=f1e82]:
      - generic [ref=f1e83]:
        - paragraph [ref=f1e84]:
          - text: Have an idea?
          - link "Let's talk →" [ref=f1e85] [cursor=pointer]:
            - /url: /contact
        - generic [ref=f1e86]:
          - text: © 2027 Alex Carter — demo content, replace in TYPO3 backend.
          - generic "Footer navigation" [ref=f1e87]:
            - link "Home" [ref=f1e88] [cursor=pointer]:
              - /url: /
            - text: ·
            - link "About" [ref=f1e89] [cursor=pointer]:
              - /url: /about
            - text: ·
            - link "Services" [ref=f1e90] [cursor=pointer]:
              - /url: /services
            - text: ·
            - link "Work" [ref=f1e91] [cursor=pointer]:
              - /url: /portfolio
            - text: ·
            - link "Pricing" [ref=f1e92] [cursor=pointer]:
              - /url: /pricing
            - text: ·
            - link "Journal" [ref=f1e93] [cursor=pointer]:
              - /url: /blog
            - text: ·
            - link "Contact" [ref=f1e94] [cursor=pointer]:
              - /url: /contact
            - text: ·
            - link "Imprint" [ref=f1e95] [cursor=pointer]:
              - /url: /imprint
            - text: ·
            - link "Privacy" [ref=f1e96] [cursor=pointer]:
              - /url: /privacy
            - text: ·
            - link "Article" [ref=f1e97] [cursor=pointer]:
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
     |                             ^ Error: services@mobile: 11.463% pixel diff
  80 |   });
  81 | }
```