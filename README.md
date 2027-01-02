<div align="center">

# AS Freelancer Theme

Modern animated freelancer portfolio theme for TYPO3 v14 — Site Set, classic content elements, portfolio records, and multilingual demo import.

[![CI](https://github.com/70ayush-dev/as_freelancer_theme/actions/workflows/ci.yml/badge.svg)](https://github.com/70ayush-dev/as_freelancer_theme/actions/workflows/ci.yml)
[![TYPO3 v14](https://img.shields.io/badge/TYPO3-v14-FF8700?logo=typo3&logoColor=white)](https://get.typo3.org/)
[![PHP](https://img.shields.io/badge/PHP-8.2--8.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-blue)](LICENSE)
[![Version](https://img.shields.io/badge/version-1.0.0-informational)](CHANGELOG.md)
[![Languages](https://img.shields.io/badge/Languages-EN%20%7C%20DE%20%7C%20FR-lightgrey)](#features)

![AS Freelancer Theme frontend (Light Mode)](Documentation/Images/06-frontend-live.png)

![AS Freelancer Theme frontend (Dark Mode)](Documentation/Images/07-frontend-dark.png)

</div>

Production-ready portfolio theme for independent designers, developers, and consultants. Extension key **`as_freelancer_theme`**, Composer package **`as-labs/as-freelancer-theme`** ([Packagist](https://packagist.org/packages/as-labs/as-freelancer-theme)).


**Links:** [TYPO3 Extension Repository (TER)](https://extensions.typo3.org/extension/as_freelancer_theme) · [Packagist](https://packagist.org/packages/as-labs/as-freelancer-theme) · [Blog post: AS Freelancer Theme for TYPO3 v14 (EN)](https://ayush404.in/lab/as-freelancer-theme-typo3/) · [Blogbeitrag auf Deutsch](https://ayush404.in/de/as-freelancer-theme-typo3/)

## Features

- **Custom content elements** — Hero, Services, Projects (inline grid), Testimonials, Stats, Pricing, FAQ, Blog teaser cards, and CTA banner; each with SVG wizard icon and backend preview.
- **Layout containers** — Section band (`asft_section`), 2-column grid (`asft_grid2`), and 3-column grid (`asft_grid3`) for nesting page content.
- **Portfolio records** — Structured `tx_asft_project` records with list/detail plugin (`asfreelancertheme_projectlist`), speaking URLs (`/portfolio/<slug>`), and `CreativeWork` JSON-LD on case studies.
- **`EXT:news` blog** — Required dependency with themed list/detail Fluid templates and speaking article URLs (`/blog/article/<slug>`); optional manual `asft_blog` teaser element.
- **GDPR contact form** — `EXT:form` contact prototype with honeypot spam protection and required privacy-policy consent (`freelancer.privacyPageUid`); styled theme CSS.
- **Site settings** — TYPO3 v14 Site Set (`as/as-freelancer-theme`): accent colour, three self-hosted font pairs, logo mode (text or image), dark mode default, animation toggle, profile, header/footer CTAs, social links, and SEO defaults.
- **EN / DE / FR** — Frontend, backend TCA, and site-set labels translated; demo ships all three languages with automatic header language switcher (hidden on single-language sites).
- **XML sitemap** — `EXT:seo` (Composer dependency and site-set dependency) serves language-aware sitemaps at `/sitemap.xml`.
- **Schema.org** — `Person`, `WebSite`, and `BreadcrumbList` in page head; `CreativeWork` on portfolio detail pages.
- **Privacy-first frontend** — Self-hosted `.woff2` fonts and bundled GSAP; zero third-party CDN requests and zero frontend cookies.
- **Performance** — Demo copy targets Lighthouse mobile scores **above 95** out of the box; WCAG 2.2 AA–oriented markup (skip link, focus states, `prefers-reduced-motion`).

## Requirements

| Component | Version |
|-----------|---------|
| TYPO3 CMS | 14.0 – 14.99 |
| PHP | 8.2 – 8.5 |
| `fluid_styled_content` | 14.x (core) |
| [`EXT:news`](https://extensions.typo3.org/extension/news) (`georgringer/news`) | ^14.0 (required) |
| `EXT:seo` | 14.x (core, required — XML sitemap) |
| `EXT:form` | 14.x (core, required — contact form) |
| `EXT:impexp` | 14.x (core, required — demo import) |

## Installation

### Composer (recommended)

```bash
composer require as-labs/as-freelancer-theme
vendor/bin/typo3 extension:setup
```

Composer installs `georgringer/news`, `typo3/cms-seo`, `typo3/cms-form`, and `typo3/cms-impexp` automatically.

### Classic / TER

1. Install and activate **`news`**, **`seo`**, **`form`**, and **`impexp`** in the Extension Manager first.
2. Upload and activate **`as_freelancer_theme`** (for example `as_freelancer_theme_1.0.0.zip` from the [TYPO3 Extension Repository](https://extensions.typo3.org/extension/as_freelancer_theme)).

### Site set and demo content

On first activation, TYPO3 imports the multilingual demo site from `Initialisation/data.xml`. Verify **Sites → Setup**: site identifier `as-freelancer`, site set **`as/as-freelancer-theme`**, and EN/DE/FR languages.

Step-by-step screenshots and troubleshooting: **[Documentation/Installation](Documentation/Installation/Index.rst)**.

## Configuration

All theme options live under **Sites → Setup → Settings** for the **`as/as-freelancer-theme`** site set (no TypoScript editing required).

| Setting | Purpose |
|---------|---------|
| `freelancer.name`, `freelancer.role`, `freelancer.tagline`, `freelancer.email` | Profile shown in header, footer, and JSON-LD |
| `freelancer.logoMode`, `freelancer.logo` | Header branding: monogram + name text, or custom logo image |
| `freelancer.privacyPageUid` | Page linked from GDPR consent on the contact form (default `9`) |
| `freelancer.theme.accentColor` | Accent colour (`--accent` CSS variable) |
| `freelancer.theme.fontPair` | `fraunces-inter`, `playfair-jakarta`, or `spacegrotesk-dmsans` |
| `freelancer.theme.darkModeDefault` | Initial colour scheme |
| `freelancer.theme.animations` | GSAP motion (`prefers-reduced-motion` always respected) |
| `freelancer.header.*`, `freelancer.footer.*` | CTA labels, links, copyright, credit line |
| `freelancer.social.*` | LinkedIn, GitHub, Dribbble, Instagram (`sameAs` in JSON-LD) |
| `freelancer.seo.description`, `freelancer.seo.ogImage` | Default meta description and Open Graph image |

Full reference: **[Documentation/Configuration](Documentation/Configuration/Index.rst)**.

## Content elements

| CType | Backend label | Description |
|-------|---------------|-------------|
| `asft_hero` | Hero & Profile Card | Badge, rotating headline, CTAs, stats strip, marquee, portrait |
| `asft_services` | Services / Skills Grid | Inline service cards with tags |
| `asft_projects` | Projects Grid (inline) | Filterable inline portfolio cards |
| `asfreelancertheme_projectlist` | Projects List & Detail | Reads `tx_asft_project` from a SysFolder |
| `asft_stats` | Stats / KPI Strip | Animated metric counters |
| `asft_testimonials` | Testimonials Slider | Client quote carousel |
| `asft_pricing` | Pricing Tiers | Pricing cards with featured plan |
| `asft_faq` | FAQ Accordion | Expandable Q&A list |
| `asft_blog` | Latest Articles Teaser | Manual article cards (blog page uses `EXT:news`) |
| `asft_cta` | CTA Banner | Call-to-action band |
| `asft_section` | Section Container | Single-column nested content |
| `asft_grid2` | 2-Column Grid | Two responsive columns |
| `asft_grid3` | 3-Column Grid | Three responsive columns |

Editor workflow: **[Documentation/Editors](Documentation/Editors/Index.rst)**.

## Documentation

Rendered TYPO3 documentation ships in **[Documentation/](Documentation/Index.rst)** (introduction, installation, configuration, editors, accessibility, SEO, changelog).

## Database notes (SQLite)

Fresh installs can use **SQLite** for local demos and CI (`typo3 setup` + `extension:setup`).

**Existing TYPO3 instances** that already ran on SQLite may hit a **TYPO3 core** Doctrine exception when applying schema updates (`IndexColumnMetadataRow` / null index metadata). This reproduces with other extensions alone (for example `container` or `news`) and is tracked on the TYPO3 Forge as [issue #110422](https://forge.typo3.org/issues/110422). It is **not** caused by this theme. For production sites and upgrades, use **MariaDB/MySQL** or **PostgreSQL** instead of SQLite.

## Development / testing

From the extension root, install dev dependencies and run the PHPUnit suites (SQLite for functional tests):

```bash
composer install
composer test              # unit + functional
composer test:unit         # Build/phpunit/UnitTests.xml
composer test:functional   # Build/phpunit/FunctionalTests.xml (requires pdo_sqlite)
```

`Tests/` and `Build/` are excluded from TER export (see `.gitattributes`). CI runs the same checks on PHP 8.2–8.5.

## Releasing

1. Bump the version in `ext_emconf.php`, `composer.json`, and `Documentation/guides.xml` (and note the release in `CHANGELOG.md` / `Documentation/Changelog/Index.rst`).
2. Commit the version bump on `main`.
3. Create an annotated tag: `git tag -a 1.0.0 -m "Release notes for TER"` (or `v1.0.0` — the publish workflow accepts both).
4. Push the tag: `git push origin 1.0.0`

Pushing a semver tag runs **Publish to TER** (GitHub Actions + `TYPO3_API_TOKEN` secret) via [Tailor](https://github.com/TYPO3/tailor).

## Support / Issues

Questions and bug reports: [GitHub Issues](https://github.com/70ayush-dev/as_freelancer_theme/issues).

## License

This extension is licensed under the **GNU General Public License v2.0 or later**. See [LICENSE](LICENSE).

## Author

**Ayush Singh** — [github.com/70ayush-dev](https://github.com/70ayush-dev) · [70ayush@gmail.com](mailto:70ayush@gmail.com) · [ayush404.in](https://ayush404.in/)

## Support

If you find this theme useful, consider supporting its development:

- [Buy Me a Coffee](https://buymeacoffee.com/ayush404)
