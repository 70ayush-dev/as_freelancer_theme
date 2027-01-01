# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: visual-pages.spec.ts >> visual: home
- Location: Tests/E2E/specs/visual-pages.spec.ts:53:3

# Error details

```
Error: home@desktop: 14.587% pixel diff


expect(received).toBeLessThan(expected)

Expected: < 1
Received:   14.586820109811601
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
        - heading "Home" [level=1] [ref=f1e20]
        - generic [ref=f1e21]:
          - generic [ref=f1e22]:
            - generic [ref=f1e23]:
              - generic [ref=f1e24]: Available for new projects
              - heading "I buildwebsites people remember." [level=1] [ref=f1e25]: I buildwebsitespeople remember.
              - paragraph [ref=f1e27]: "I'm Alex Carter — a freelance designer & developer helping brands launch fast, beautiful, conversion-focused websites. Demo content: any freelancer replaces name, photo and text in the TYPO3 backend."
              - generic [ref=f1e28]:
                - link "See my work →" [ref=f1e29] [cursor=pointer]:
                  - /url: /portfolio
                - link "View pricing" [ref=f1e30] [cursor=pointer]:
                  - /url: /pricing
              - generic [ref=f1e31]:
                - generic [ref=f1e32]:
                  - generic [ref=f1e33]: 120+
                  - text: Projects delivered
                - generic [ref=f1e34]:
                  - generic [ref=f1e35]: 8 yrs
                  - text: Experience
                - generic [ref=f1e36]:
                  - generic [ref=f1e37]: 98%
                  - text: Happy clients
            - complementary "Freelancer profile card" [ref=f1e38]:
              - img "Alex Carter" [ref=f1e40]
              - generic [ref=f1e41]:
                - generic [ref=f1e42]:
                  - generic [ref=f1e43]:
                    - paragraph [ref=f1e44]: Alex Carter
                    - paragraph [ref=f1e45]: Freelance Designer & Developer
                    - paragraph [ref=f1e46]: Remote · Working worldwide
                  - generic [ref=f1e47]: Available
                - generic [ref=f1e48]:
                  - generic [ref=f1e49]: 120+Projects delivered
                  - generic [ref=f1e50]: 8 yrsExperience
                  - generic [ref=f1e51]: ★ 5.080+ reviews
                - generic [ref=f1e52]:
                  - generic [ref=f1e53]:
                    - link "LinkedIn" [ref=f1e54] [cursor=pointer]:
                      - /url: https://www.linkedin.com/
                      - text: in
                    - link "GitHub" [ref=f1e55] [cursor=pointer]:
                      - /url: https://github.com/
                      - text: GH
                    - link "Dribbble" [ref=f1e56] [cursor=pointer]:
                      - /url: https://dribbble.com/
                      - text: Dr
                    - link "Instagram" [ref=f1e57] [cursor=pointer]:
                      - /url: https://www.instagram.com/
                      - text: IG
                  - link "Hire me →" [ref=f1e58] [cursor=pointer]:
                    - /url: /contact
          - generic [ref=f1e60]: Web Design ✦TYPO3 Development ✦Branding ✦E-commerce ✦SEO ✦UI / UX ✦Web Design ✦TYPO3 Development ✦Branding ✦E-commerce ✦SEO ✦UI / UX ✦Web Design ✦TYPO3 Development ✦Branding ✦E-commerce ✦SEO ✦UI / UX ✦Web Design ✦TYPO3 Development ✦Branding ✦E-commerce ✦SEO ✦UI / UX ✦
        - generic [ref=f1e62]:
          - paragraph [ref=f1e63]: What I do
          - heading "Services that move your business forward" [level=2] [ref=f1e64]
          - generic [ref=f1e65]:
            - article [ref=f1e66]:
              - generic [ref=f1e67]: "01"
              - heading "Web Design" [level=3] [ref=f1e68]
              - paragraph [ref=f1e69]: Modern, conversion-focused websites designed around your brand and your customers.
              - generic [ref=f1e70]: UI/UXFigmaResponsive
            - article [ref=f1e71]:
              - generic [ref=f1e72]: "02"
              - heading "TYPO3 Development" [level=3] [ref=f1e73]
              - paragraph [ref=f1e74]: Fast, secure TYPO3 builds — custom extensions, content elements and clean Fluid templates.
              - generic [ref=f1e75]: TYPO3 v12–v14PHPExtbase
            - article [ref=f1e76]:
              - generic [ref=f1e77]: "03"
              - heading "E-commerce" [level=3] [ref=f1e78]
              - paragraph [ref=f1e79]: "Shops that sell: product pages, checkout and payments tuned for conversion."
              - generic [ref=f1e80]: ShopPaymentsCRO
            - article [ref=f1e81]:
              - generic [ref=f1e82]: "04"
              - heading "Branding" [level=3] [ref=f1e83]
              - paragraph [ref=f1e84]: Logos and visual identities that make small businesses look established.
              - generic [ref=f1e85]: LogoIdentityGuidelines
            - article [ref=f1e86]:
              - generic [ref=f1e87]: "05"
              - heading "SEO & Speed" [level=3] [ref=f1e88]
              - paragraph [ref=f1e89]: Technical SEO, Core Web Vitals and accessibility so Google — and people — love your site.
              - generic [ref=f1e90]: SEOCWVA11y
            - article [ref=f1e91]:
              - generic [ref=f1e92]: "06"
              - heading "Care & Support" [level=3] [ref=f1e93]
              - paragraph [ref=f1e94]: Updates, backups, monitoring and small improvements, handled for you monthly.
              - generic [ref=f1e95]: MaintenanceSecuritySupport
        - generic [ref=f1e97]:
          - paragraph [ref=f1e98]: Selected work
          - heading "Recent projects" [level=2] [ref=f1e99]
          - generic [ref=f1e101]:
            - article [ref=f1e102]:
              - img "Lumen Studio" [ref=f1e104]
              - generic [ref=f1e105]:
                - generic [ref=f1e106]:
                  - heading "Lumen Studio" [level=3] [ref=f1e107]
                  - paragraph [ref=f1e108]: Brand site for a photography studio
                - link "Ask about Lumen Studio" [ref=f1e109] [cursor=pointer]:
                  - /url: /contact
                  - text: ↗
            - article [ref=f1e110]:
              - img "Northwind Coffee" [ref=f1e112]
              - generic [ref=f1e113]:
                - generic [ref=f1e114]:
                  - heading "Northwind Coffee" [level=3] [ref=f1e115]
                  - paragraph [ref=f1e116]: E-commerce shop, +64% online sales
                - link "Ask about Northwind Coffee" [ref=f1e117] [cursor=pointer]:
                  - /url: /contact
                  - text: ↗
            - article [ref=f1e118]:
              - img "Atlas Legal" [ref=f1e120]
              - generic [ref=f1e121]:
                - generic [ref=f1e122]:
                  - heading "Atlas Legal" [level=3] [ref=f1e123]
                  - paragraph [ref=f1e124]: Corporate site with client portal
                - link "Ask about Atlas Legal" [ref=f1e125] [cursor=pointer]:
                  - /url: /contact
                  - text: ↗
            - article [ref=f1e126]:
              - img "Bloom Cosmetics" [ref=f1e128]
              - generic [ref=f1e129]:
                - generic [ref=f1e130]:
                  - heading "Bloom Cosmetics" [level=3] [ref=f1e131]
                  - paragraph [ref=f1e132]: Identity & packaging refresh
                - link "Ask about Bloom Cosmetics" [ref=f1e133] [cursor=pointer]:
                  - /url: /contact
                  - text: ↗
        - generic [ref=f1e136]:
          - paragraph [ref=f1e137]: Client love
          - generic [ref=f1e138]:
            - blockquote [ref=f1e139]: “Alex rebuilt our site and enquiries doubled in the first month. Fast, honest, brilliant.”
            - paragraph [ref=f1e140]: Sarah Miller — Lumen Studio
          - generic [ref=f1e141]:
            - button "Previous testimonial" [ref=f1e142]: ←
            - button "Next testimonial" [ref=f1e143]: →
    - contentinfo [ref=f1e144]:
      - generic [ref=f1e145]:
        - paragraph [ref=f1e146]:
          - text: Have an idea?
          - link "Let's talk →" [ref=f1e147] [cursor=pointer]:
            - /url: /contact
        - generic [ref=f1e148]:
          - text: © 2027 Alex Carter — demo content, replace in TYPO3 backend.
          - generic "Footer navigation" [ref=f1e149]:
            - link "Home" [ref=f1e150] [cursor=pointer]:
              - /url: /
            - text: ·
            - link "About" [ref=f1e151] [cursor=pointer]:
              - /url: /about
            - text: ·
            - link "Services" [ref=f1e152] [cursor=pointer]:
              - /url: /services
            - text: ·
            - link "Work" [ref=f1e153] [cursor=pointer]:
              - /url: /portfolio
            - text: ·
            - link "Pricing" [ref=f1e154] [cursor=pointer]:
              - /url: /pricing
            - text: ·
            - link "Journal" [ref=f1e155] [cursor=pointer]:
              - /url: /blog
            - text: ·
            - link "Contact" [ref=f1e156] [cursor=pointer]:
              - /url: /contact
            - text: ·
            - link "Imprint" [ref=f1e157] [cursor=pointer]:
              - /url: /imprint
            - text: ·
            - link "Privacy" [ref=f1e158] [cursor=pointer]:
              - /url: /privacy
            - text: ·
            - link "Article" [ref=f1e159] [cursor=pointer]:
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
     |                             ^ Error: home@desktop: 14.587% pixel diff
  80 |   });
  81 | }
```