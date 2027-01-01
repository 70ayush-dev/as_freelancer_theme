# Changelog

## 0.2.0 - Unreleased
- Camino-level install: `Initialisation/data.xml` demo import on first
  activation (7 pages, 35 content elements, site configuration) plus
  `as-freelancer:seed-demo` CLI command (DataHandler); both generated from
  `Initialisation/demo-content.json`.
- Container elements (section, 2-column and 3-column grids) using plain
  TYPO3 core inline relations - no extra extension required.
- Content element items are now actually parsed and rendered (cards,
  filters, counters, slider, pricing, FAQ + FAQPage schema); hero profile
  card, marquee and secondary button.
- fluid_styled_content is a declared dependency; core elements (text,
  textmedia, header, menu, form, ...) render with the theme frame layout:
  frame classes (incl. surface/tint/dark bands) and
  space_before/after classes (extra-small to extra-large).
- No hardcoded UI text: locallang/backend/site-set XLF labels, English and
  German; TCA via addRecordType, backend layouts as separate TSconfig files,
  content-element wizard entries.
- CSS split into variables/base/layout/components/content-elements/forms/
  dark/responsive sources with custom properties, shipped as minified
  `theme.min.css` (Tools/build-css.py); Tools/validate.py added.
- Fixed FlexForm paths for FAQ/CTA elements and the f:asset.meta usage
  (now f:page.meta).
- Install-tested in real TYPO3 14.3.14 (SQLite, alongside Camino) and fixed:
  ext_tables.sql index that broke SQLite schema migration (columns dropped),
  data.xml container relations + t3:// button-link softrefs (children/links
  now import correctly, also under a subpath site base), core element
  headers missing in the Default layout, f:translate domain
  (as_freelancer_theme.messages) and %s placeholders, llms.txt
  FLUIDTEMPLATE file=/format=txt, seed-demo backend authentication and
  link remapping, container child heading size. Screenshots in
  Tests/Screenshots/extension-*.png.

## 0.1.0 - Unreleased
- Initial TYPO3 v14 freelancer theme: site set, page templates, content elements, dark mode, local GSAP/Lenis, SEO/AEO/GEO schema, WCAG 2.2 AA basics.
