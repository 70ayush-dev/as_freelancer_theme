# AS Freelancer Theme for TYPO3 v14

A modern, accessible portfolio theme any freelancer can use — designer, developer,
consultant or creator. Inspired by TYPO3's Camino default theme approach (site set,
no third-party dependencies, encapsulated) and classic freelancer themes, with
original code and dummy content.

## Features
- TYPO3 v14 site set `as/as-freelancer-theme` with editable site settings
- Page templates: Home, About, Services, Portfolio, Pricing, Blog, Contact, Default
- Content elements: Hero, Services, Projects, Stats, Testimonials, Pricing, FAQ, CTA
- Dark mode toggle (saved per visitor), GSAP + ScrollTrigger + Lenis smooth scroll
  bundled locally — **no CDN, no Google Fonts, no tracking**
- SEO/AEO/GEO: Person + ProfessionalService + FAQPage + BreadcrumbList JSON-LD,
  Open Graph/Twitter meta, hreflang via TYPO3 SEO, sitemap via EXT:seo,
  `llms.txt` endpoint for AI search engines
- WCAG 2.2 AA / EN 301 549 (BFSG) oriented: skip link, visible focus, aria labels,
  keyboard-operable menu/FAQ/filter, `prefers-reduced-motion`, contrast-checked colours
- Dummy content only (Alex Carter placeholder) — replace with your own

## Installation
Composer mode:
```
composer require as/as-freelancer-theme
```
Classic mode: download from TER, activate in Extension Manager.

Then: Sites > Setup > your site > add set **AS Freelancer Theme** as dependency.
Pick a backend layout per page (Freelancer: Home / Content / Portfolio ...).
Adjust name, role, email, socials and colours in Site Settings.

## Documentation
See `Documentation/` (TER manual). Author: Ayush Singh — https://ayush404.in/
Licence: GPL-2.0-or-later. Bundled libraries: see Vendor/LICENSES.md.
