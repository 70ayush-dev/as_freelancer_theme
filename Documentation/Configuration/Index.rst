.. include:: /Includes.rst.txt

.. _configuration:

=============
Configuration
=============

All theme options are managed through the **`as/as-freelancer-theme`** Site Set
under **Sites → Setup → Settings** (no TypoScript editing required).

Key Site Settings
=================

* **Freelancer Profile**
  * `freelancer.name`, `freelancer.role`, `freelancer.tagline`, `freelancer.email`
  * `freelancer.logoMode`: `text` (monogram + name) or `image` (uses `freelancer.logo`)
  * `freelancer.privacyPageUid`: Page UID linked from the contact form's GDPR consent checkbox (default `9`)
* **Appearance & Motion**
  * `freelancer.theme.accentColor`: Colour picker applied via `--accent` CSS custom property (default `#e85d04`)
  * `freelancer.theme.fontPair`: Select from 3 self-hosted font pairs:
    * `fraunces-inter` — Fraunces + Inter (Editorial)
    * `playfair-jakarta` — Playfair Display + Plus Jakarta Sans (Refined)
    * `spacegrotesk-dmsans` — Space Grotesk + DM Sans (Geometric)
  * `freelancer.theme.darkModeDefault`: Start in dark mode by default
  * `freelancer.theme.animations`: Toggle GSAP & Lenis motion (`prefers-reduced-motion` always disables animations)
* **Header, Footer, Social & SEO**
  * Custom CTA labels/links, copyright/credit text, LinkedIn/GitHub/Dribbble/Instagram URLs (used in `Person` JSON-LD `sameAs`), default meta description and OG image.
* **XML sitemap**
  * With `EXT:seo` active (included in the site set), TYPO3 exposes `/sitemap.xml`. On multilingual sites each language base has its own sitemap index URL.

Multilingual Setup
==================

The demo site ships with **English (`/`)**, **German (`/de/`)**, and
**French (`/fr/`)**. The header language switcher renders automatically whenever
more than one language is enabled and hides itself on single-language sites.
