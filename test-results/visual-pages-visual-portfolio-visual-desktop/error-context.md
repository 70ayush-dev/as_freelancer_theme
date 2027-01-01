# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: visual-pages.spec.ts >> visual: portfolio
- Location: Tests/E2E/specs/visual-pages.spec.ts:53:3

# Error details

```
Error: portfolio@desktop: 46.283% pixel diff


expect(received).toBeLessThan(expected)

Expected: < 1
Received:   46.28291493042637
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
          - text: /Work
        - heading "Portfolio" [level=1] [ref=f1e22]
        - generic [ref=f1e24]:
          - paragraph [ref=f1e25]: Portfolio
          - heading "Selected work & case studies" [level=2] [ref=f1e26]
          - generic [ref=f1e27]:
            - generic [ref=f1e29]:
              - text: Portfolio
              - heading "Selected work & case studies" [level=2] [ref=f1e30]
              - paragraph [ref=f1e31]: Each project below is stored as a structured TYPO3 record with its own speaking detail page, gallery and results.
            - tablist "Filter projects by category" [ref=f1e32]:
              - button "All" [pressed] [ref=f1e33]
              - button "E-commerce" [ref=f1e34]
              - button "Websites" [ref=f1e35]
              - button "Branding" [ref=f1e36]
            - generic [ref=f1e37]:
              - article [ref=f1e38]:
                - link "Nordic Roast CoffeeE-commerce Nordic Roast ApS2026 Nordic Roast Coffee Specialty coffee subscription storefront with editorial storytelling and sub-second page loads. View case study →" [ref=f1e39] [cursor=pointer]:
                  - /url: /portfolio/nordic-roast-coffee
                  - generic [ref=f1e40]:
                    - img "Nordic Roast Coffee" [ref=f1e41]
                    - text: E-commerce
                  - generic [ref=f1e42]:
                    - generic [ref=f1e43]: Nordic Roast ApS2026
                    - heading "Nordic Roast Coffee" [level=3] [ref=f1e44]
                    - paragraph [ref=f1e45]: Specialty coffee subscription storefront with editorial storytelling and sub-second page loads.
                    - text: View case study →
              - article [ref=f1e46]:
                - link "Kova Architecture StudioWebsites Kova Architects2026 Kova Architecture Studio Minimalist editorial portfolio showcasing residential timber architecture across Northern Europe. View case study →" [ref=f1e47] [cursor=pointer]:
                  - /url: /portfolio/kova-architecture-studio
                  - generic [ref=f1e48]:
                    - img "Kova Architecture Studio" [ref=f1e49]
                    - text: Websites
                  - generic [ref=f1e50]:
                    - generic [ref=f1e51]: Kova Architects2026
                    - heading "Kova Architecture Studio" [level=3] [ref=f1e52]
                    - paragraph [ref=f1e53]: Minimalist editorial portfolio showcasing residential timber architecture across Northern Europe.
                    - text: View case study →
              - article [ref=f1e54]:
                - link "Veloce Mobility IdentityBranding Veloce Mobility GmbH2025 Veloce Mobility Identity Complete visual identity, typography system and launch microsite for an urban e-bike brand. View case study →" [ref=f1e55] [cursor=pointer]:
                  - /url: /portfolio/veloce-mobility-identity
                  - generic [ref=f1e56]:
                    - img "Veloce Mobility Identity" [ref=f1e57]
                    - text: Branding
                  - generic [ref=f1e58]:
                    - generic [ref=f1e59]: Veloce Mobility GmbH2025
                    - heading "Veloce Mobility Identity" [level=3] [ref=f1e60]
                    - paragraph [ref=f1e61]: Complete visual identity, typography system and launch microsite for an urban e-bike brand.
                    - text: View case study →
              - article [ref=f1e62]:
                - link "Lumen Analytics SaaSWebsites Lumen Metrics Inc.2025 Lumen Analytics SaaS High-converting B2B marketing site and documentation hub for a privacy-first analytics platform. View case study →" [ref=f1e63] [cursor=pointer]:
                  - /url: /portfolio/lumen-analytics-saas
                  - generic [ref=f1e64]:
                    - img "Lumen Analytics SaaS" [ref=f1e65]
                    - text: Websites
                  - generic [ref=f1e66]:
                    - generic [ref=f1e67]: Lumen Metrics Inc.2025
                    - heading "Lumen Analytics SaaS" [level=3] [ref=f1e68]
                    - paragraph [ref=f1e69]: High-converting B2B marketing site and documentation hub for a privacy-first analytics platform.
                    - text: View case study →
              - article [ref=f1e70]:
                - link "Solis Botanical SkincareE-commerce Solis Labs2025 Solis Botanical Skincare Refined e-commerce experience with ingredient transparency and editorial routines. View case study →" [ref=f1e71] [cursor=pointer]:
                  - /url: /portfolio/solis-botanical-skincare
                  - generic [ref=f1e72]:
                    - img "Solis Botanical Skincare" [ref=f1e73]
                    - text: E-commerce
                  - generic [ref=f1e74]:
                    - generic [ref=f1e75]: Solis Labs2025
                    - heading "Solis Botanical Skincare" [level=3] [ref=f1e76]
                    - paragraph [ref=f1e77]: Refined e-commerce experience with ingredient transparency and editorial routines.
                    - text: View case study →
              - article [ref=f1e78]:
                - link "Atelier Forma EditorialWebsites Atelier Forma Zürich2025 Atelier Forma Editorial Multilingual digital publication and exhibition archive for a Zurich design collective. View case study →" [ref=f1e79] [cursor=pointer]:
                  - /url: /portfolio/atelier-forma-editorial
                  - generic [ref=f1e80]:
                    - img "Atelier Forma Editorial" [ref=f1e81]
                    - text: Websites
                  - generic [ref=f1e82]:
                    - generic [ref=f1e83]: Atelier Forma Zürich2025
                    - heading "Atelier Forma Editorial" [level=3] [ref=f1e84]
                    - paragraph [ref=f1e85]: Multilingual digital publication and exhibition archive for a Zurich design collective.
                    - text: View case study →
    - contentinfo [ref=f1e86]:
      - generic [ref=f1e87]:
        - paragraph [ref=f1e88]:
          - text: Have an idea?
          - link "Let's talk →" [ref=f1e89] [cursor=pointer]:
            - /url: /contact
        - generic [ref=f1e90]:
          - text: © 2027 Alex Carter — demo content, replace in TYPO3 backend.
          - generic "Footer navigation" [ref=f1e91]:
            - link "Home" [ref=f1e92] [cursor=pointer]:
              - /url: /
            - text: ·
            - link "About" [ref=f1e93] [cursor=pointer]:
              - /url: /about
            - text: ·
            - link "Services" [ref=f1e94] [cursor=pointer]:
              - /url: /services
            - text: ·
            - link "Work" [ref=f1e95] [cursor=pointer]:
              - /url: /portfolio
            - text: ·
            - link "Pricing" [ref=f1e96] [cursor=pointer]:
              - /url: /pricing
            - text: ·
            - link "Journal" [ref=f1e97] [cursor=pointer]:
              - /url: /blog
            - text: ·
            - link "Contact" [ref=f1e98] [cursor=pointer]:
              - /url: /contact
            - text: ·
            - link "Imprint" [ref=f1e99] [cursor=pointer]:
              - /url: /imprint
            - text: ·
            - link "Privacy" [ref=f1e100] [cursor=pointer]:
              - /url: /privacy
            - text: ·
            - link "Article" [ref=f1e101] [cursor=pointer]:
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
     |                             ^ Error: portfolio@desktop: 46.283% pixel diff
  80 |   });
  81 | }
```