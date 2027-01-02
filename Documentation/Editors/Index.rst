.. include:: /Includes.rst.txt

.. _editors:

=============
Editors Guide
=============

Content Elements
================

All custom elements appear first in the **New Content Element Wizard** under
**Freelancer Theme** and **Freelancer Containers**, each with a dedicated SVG icon
and backend preview card:

* **Hero & Profile Card (`asft_hero`)**: Eyebrow badge, 2-line headline with rotating words, CTAs, KPI strip, marquee, and portrait card.
* **Services / Skills Grid (`asft_services`)**: Inline cards with title, copy, and skill tags.
* **Projects List & Detail (`asfreelancertheme_projectlist`)**: Reads structured `tx_asft_project` records from a chosen SysFolder with category filter, limit, and speaking case-study detail URLs (`/portfolio/<slug>`).
* **Projects Grid Inline (`asft_projects`)**: Filterable inline portfolio cards for quick landing pages.
* **Stats / KPI Strip (`asft_stats`)**: Animated metric counters.
* **Testimonials Slider (`asft_testimonials`)**: Interactive client quote carousel.
* **Pricing Tiers (`asft_pricing`)**: Transparent pricing cards with featured plan highlight.
* **FAQ Accordion (`asft_faq`)**: Accessible expandable Q&A list.
* **Latest Articles Teaser (`asft_blog`)**: Optional manual article teaser cards (the main Blog uses `EXT:news`).
* **CTA Banner (`asft_cta`)**: High-contrast call-to-action band.
* **Containers (`asft_section`, `asft_grid2`, `asft_grid3`)**: Nest standard or theme elements inside styled section bands and 2- or 3-column responsive grids (see the **About** page in the demo).

Managing Portfolio Case Studies
===============================

Open the **Projects** SysFolder in **Content → Records** to add or translate
**Portfolio Project (`tx_asft_project`)** records. Each record supports title,
auto-generated slug, teaser, RTE case study description, client, year, services,
category, live link, results/metrics (`Value | Label` per line), main image,
gallery images, featured toggle, and SEO overrides.

Managing Blog Articles (EXT:news)
=================================

Open the **News** SysFolder in **Content → Records** to publish or translate
**News** records. The Blog page renders the styled list view and links each post
to its speaking detail URL (`/blog/article/<slug>`).
