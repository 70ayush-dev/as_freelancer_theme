# AS Freelancer Theme (`as_freelancer_theme`)

A production-ready, TER-ready **TYPO3 v14** portfolio theme for independent designers, developers, and consultants. Built on TYPO3 v14 Site Sets, classic TCA content elements with inline child records, structured portfolio records (`tx_asft_project`), full `EXT:news` blog integration, EN/DE/FR localization, GDPR-ready `EXT:form` contact form, Schema.org JSON-LD, self-hosted typography and animations, and one-click demo import.

## Highlights

- **TYPO3 v14 Site Set (`as/as-freelancer-theme`)** — Accent colour picker, 3 self-hosted font pair presets (`Fraunces + Inter`, `Playfair Display + Plus Jakarta Sans`, `Space Grotesk + DM Sans`), header logo mode (name text or logo image), dark mode default, animation toggle, privacy page UID, and social links.
- **Portfolio Records (`tx_asft_project`)** — Stored in a SysFolder with title, speaking slug (`/portfolio/<slug>`), client, year, services/tags, category filter, results/metrics, RTE case study, main image, gallery, and SEO fields — plus the existing inline `asft_projects` element.
- **EXT:news Blog Integration** — Required dependency (`georgringer/news: ^14.0`) with styled editorial list + detail templates, 3 multilingual demo articles, and speaking URLs (`/blog/article/<slug>`). Optional `asft_blog` manual teaser element remains available.
- **Layout Containers** — Section (`asft_section`), 2-Column Grid (`asft_grid2`), and 3-Column Grid (`asft_grid3`), demonstrated live on the **About** page.
- **EN / DE / FR Multilingual** — Full XLIFF translations for frontend, backend TCA, and site settings, plus localized demo content and an automatic header language switcher (hidden on single-language sites).
- **GDPR & Cookie-Free** — Zero external CDN requests, zero frontend cookies, self-hosted `.woff2` fonts and GSAP/Lenis, plus a contact form with honeypot spam protection and required Privacy Policy consent checkbox.
- **Editor Polish** — Custom SVG wizard icons for every element, backend preview templates, clean wizard group ordering, and hidden noisy core CTypes.
- **Schema.org JSON-LD** — `Person`, `WebSite`, `BreadcrumbList`, and `CreativeWork` on portfolio case studies.
- **XML sitemap (`EXT:seo`)** — With core `EXT:seo` enabled, TYPO3 serves language-aware sitemaps at `/sitemap.xml` (and per-site-language variants when using multiple languages).

## Installation

### Composer (Recommended)

```bash
composer require as/as-freelancer-theme:^1.0
vendor/bin/typo3 extension:setup
```

`georgringer/news` (`^14.0`) and `typo3/cms-seo` (`^14.0`) are installed automatically as Composer dependencies. On first activation, TYPO3 imports the complete 3-language demo site from `Initialisation/data.xml`.

### Classic Mode / TER

1. Install and activate **`news`** (`georgringer/news` `^14.0`) and **`seo`** (core) in the Extension Manager first.
2. Upload `as_freelancer_theme_1.0.0.zip` in **Admin Tools → Extensions → Upload Extension**.
3. Activate `as_freelancer_theme`. TYPO3 automatically imports the demo pages, portfolio projects, news articles, and site configuration.

See `Documentation/` for full installation screenshots, site settings reference, and editor guide.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
