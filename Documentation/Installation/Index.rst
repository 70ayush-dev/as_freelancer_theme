.. include:: /Includes.rst.txt

.. _installation:

============
Installation
============

Requirements
============

* TYPO3 CMS **14.0 – 14.99**
* PHP **8.2 – 8.5**
* `EXT:fluid_styled_content` (core)
* `EXT:news` (`georgringer/news` **^14.0**) — required dependency for the Blog
* `EXT:seo` (core) — required for XML sitemaps (`/sitemap.xml`, per language on multilingual sites)
* `EXT:form` (core) — required for the GDPR contact form
* `EXT:impexp` (core) — required for automatic demo import from `Initialisation/data.xml`

Composer installation (recommended)
===================================

.. code-block:: bash

   composer require as/as-freelancer-theme:^1.0
   vendor/bin/typo3 extension:setup

Composer installs `georgringer/news`, `EXT:seo`, `EXT:form`, and `EXT:impexp`
automatically. On first activation, TYPO3 imports the full EN/DE/FR demo site, 6
portfolio case studies, 3 news articles, and site configuration from
`Initialisation/data.xml`.

Classic mode (TER / ZIP upload)
===============================

.. important::
   In classic (non-Composer) installations, install and activate **`news`**
   (`georgringer/news` ^14.0), **`seo`**, **`form`**, and **`impexp`** (core)
   first before activating `as_freelancer_theme`.

1. Open **Admin Tools → Extensions** and confirm Sudo Mode if prompted.
2. Click **Upload Extension**, select `as_freelancer_theme_1.0.0.zip`, and upload.

.. figure:: /Images/01-extension-manager-upload.png
   :alt: Uploading as_freelancer_theme_1.0.0.zip in the TYPO3 v14 Extension Manager

   Step 1: Uploading the TER ZIP archive in Extension Manager.

3. Locate `as_freelancer_theme` under **Local** extensions and click **Activate**.

.. figure:: /Images/02-extension-activated.png
   :alt: AS Freelancer Theme activated in Extension Manager

   Step 2: Extension activated alongside EXT:news.

4. Open **Sites → Setup** to verify the imported `as-freelancer` site
   configuration with the `as/as-freelancer-theme` site set and EN/DE/FR
   languages.

.. figure:: /Images/03-site-configuration.png
   :alt: Site configuration showing as/as-freelancer-theme site set

   Step 3: Site configuration with the AS Freelancer Theme site set.

5. Open **Content → Layout** to inspect the imported page tree and custom
   backend previews.

.. figure:: /Images/04-page-tree-and-previews.png
   :alt: Imported page tree and backend content previews

   Step 4: Imported page tree, SysFolders, and backend preview cards.

6. Click any content element (for example the Hero stage) to edit copy, badges,
   or inline items directly.

.. figure:: /Images/05-backend-edit-hero.png
   :alt: Editing the Hero element in the TYPO3 backend

   Step 5: Editing the Hero availability badge in the backend.

7. Open the frontend to see your live multilingual portfolio site.

SQLite on existing instances
=============================

SQLite is fine for **new** Composer or CI installs. If you **upgrade** an
installation that already used SQLite, schema migration can fail inside **TYPO3
core** (Doctrine ``IndexColumnMetadataRow`` / missing index metadata). The same
failure appears with ``container`` or ``news`` alone — see `TYPO3 Forge issue
#110422 <https://forge.typo3.org/issues/110422>`_. This theme does not ship a
workaround; use **MariaDB/MySQL** or **PostgreSQL** for existing production or
long-lived instances.

.. figure:: /Images/06-frontend-live.png
   :alt: Live AS Freelancer Theme frontend

   Step 6: Live frontend with updated Hero badge, language switcher, and cookie-free assets.
