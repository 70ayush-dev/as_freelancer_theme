# AS Freelancer Theme for TYPO3 v14

A modern, accessible portfolio theme any freelancer can use — designer, developer,
consultant or creator. Camino-style install experience: activate the extension and
a complete demo site (Home, About, Services, Portfolio, Pricing, Blog, Contact)
is imported for you. Original code and dummy content, no third-party dependencies
beyond TYPO3 core (`fluid_styled_content`).

## Features

- **One-click demo content**: `Initialisation/data.xml` (TYPO3 impexp format) is
  imported automatically on first activation, including the site configuration
  with the `as/as-freelancer-theme` set. Alternative/repeatable path:
  `vendor/bin/typo3 as-freelancer:seed-demo [--parent-page=UID] [--force]`
  (DataHandler). Both read the same source: `Initialisation/demo-content.json`.
- **Site set** `as/as-freelancer-theme` with editable Site Settings
  (name, role, tagline, email, location, availability, portrait, socials,
  SEO defaults, dark-mode default, animations) — labels in English + German.
- **Page templates / backend layouts**: Home (hero area + content), About,
  Services, Portfolio, Pricing, Blog, Contact, Default (with sidebar).
- **Content elements**: Hero with profile card + marquee, Services, Projects
  (category filter), Stats (animated counters), Testimonials (slider),
  Pricing, FAQ (native accordion + FAQPage JSON-LD), Call to action.
  Items are edited as one-per-line FlexForm text: `Title | Text | Extra | Category`.
- **Containers without extra extensions**: Section (1 column), Grid 2 and
  Grid 3 columns. Children are normal `tt_content` records edited as inline
  (IRRE) relations inside the container; any core/theme element works inside.
  (`b13/container` is suggested only if you want drag-and-drop nesting in the
  page module — it is not required.)
- **Core elements styled**: text, textmedia, textpic, header, menu_*, bullets,
  table, uploads and EXT:form (`form_formframework`) render through
  fluid_styled_content with the theme frame layout — `frame_class`
  (incl. theme bands: card surface / tinted / dark) and
  `space_before_class` / `space_after_class`
  (extra-small … extra-large) all work.
- **No hardcoded UI text**: Fluid strings in `locallang.xlf`, backend/TCA/
  FlexForm/backend-layout labels in `backend.xlf`, site-set labels in
  `Configuration/Sets/Freelancer/labels.xlf` — each with a German (`de.*`)
  translation. Personal data comes from Site Settings, content from records.
- **Dark mode** toggle (saved per visitor, respects system + site default),
  GSAP + ScrollTrigger + Lenis bundled locally — **no CDN, no Google Fonts,
  no tracking**.
- **CSS, split + minified**: readable sources in `Resources/Public/Css/`
  (`variables.css` design tokens, `base`, `layout`, `components`,
  `content-elements`, `forms`, `dark`, `responsive`) built into the shipped
  `theme.min.css` bundle that TypoScript loads.
- **SEO/AEO/GEO**: Person + ProfessionalService + FAQPage + BreadcrumbList
  JSON-LD, Open Graph/Twitter meta, hreflang/sitemap via EXT:seo,
  `llms.txt` endpoint (`/?type=2026`).
- **WCAG 2.2 AA / BFSG oriented**: skip link, visible focus, aria labels,
  keyboard-operable menu/filter/slider, native FAQ accordion,
  `prefers-reduced-motion`, contrast-checked colours.
- Dummy content only (Alex Carter placeholder) — replace with your own.

## Installation

Composer mode:

```
composer require as/as-freelancer-theme
```

Classic mode: download from TER, activate in the Extension Manager.

On **first activation** TYPO3 imports `Initialisation/data.xml`: you get the
demo page tree plus a site configuration (`as-freelancer`, base `/`) with this
theme set already assigned. Then open **Site Settings** and replace the
placeholder name/role/email/socials. If you already had a site, check the
Sites module and point your site at the imported Home page (or delete the
imported site configuration and add the set `as/as-freelancer-theme` to your
existing site instead).

Already activated once (import runs only once), or seeding into an existing
tree? Use the CLI command:

```
vendor/bin/typo3 as-freelancer:seed-demo                 # new root page tree
vendor/bin/typo3 as-freelancer:seed-demo --parent-page=42
```

Afterwards create/adjust the site configuration (root page + set dependency)
and clear caches.

Requires TYPO3 v14, PHP 8.2+. Recommended: EXT:seo, EXT:form, EXT:impexp
(for the automatic import).

## Development

No Node/npm needed — Python 3 standard library only:

```
python3 Tools/build-css.py          # CSS sources -> theme.min.css
python3 Tools/generate-data-xml.py  # demo-content.json -> Initialisation/data.xml
python3 Tools/validate.py           # php -l, XML/YAML/JSON, data.xml structure,
                                    # hardcoded-string + translation-key checks
```

Edit CSS in the split source files (colours/spacing/typography are CSS custom
properties in `variables.css`, dark values in `dark.css`), then rebuild the
bundle. Edit demo copy in `Initialisation/demo-content.json`, then regenerate
`data.xml`.

## Documentation

See `Documentation/` (TER manual). Author: Ayush Singh — https://ayush404.in/
Licence: GPL-2.0-or-later. Bundled libraries: see
`Resources/Public/JavaScript/Vendor/LICENSES.md`.
