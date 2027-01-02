# Changelog

## 1.0.0 — 2027-01-01

- **Required core extensions**: `EXT:seo` (XML sitemap at `/sitemap.xml`), `EXT:form` (GDPR contact form finisher), and `EXT:impexp` (one-click demo import) are hard dependencies in Composer and `ext_emconf.php`.
- **Portfolio records (`tx_asft_project`)**: New table, Extbase `asfreelancertheme_projectlist` plugin with category filter, limit, storage folder, case study detail view, speaking URLs (`/portfolio/<slug>`), and `CreativeWork` JSON-LD.
- **EXT:news blog integration**: Hard dependency on `georgringer/news: ^14.0` with styled list/detail Fluid templates, 3 multilingual demo articles, and speaking URLs.
- **Containers in demo**: About page built with `asft_section`, `asft_grid2`, and `asft_grid3`.
- **Site settings**: Added accent colour picker, 3 self-hosted font pair presets, logo mode (`text`/`image`), and privacy page UID.
- **EN / DE / FR localization**: Complete frontend, backend, and site-set XLIFF translations, localized demo content, and automatic language switcher.
- **GDPR contact form**: Added `EXT:form` Honeypot field and required Privacy Policy consent checkbox linked to `freelancer.privacyPageUid`.
- **Editor polish**: 14 custom SVG wizard icons, backend preview templates for all elements, clean wizard group ordering, and hidden unused core CTypes.
- **Schema.org JSON-LD**: `Person`, `WebSite`, `BreadcrumbList`, and `CreativeWork`.
- **TER & production readiness**: Valid `ext_emconf.php`, `composer.json`, `LICENSE`, `Resources/Public/Icons/Extension.svg`, `.gitattributes`, minified CSS, and full TYPO3 `Documentation/`.
