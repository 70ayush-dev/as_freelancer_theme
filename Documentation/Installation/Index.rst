.. include:: /Includes.rst.txt

============
Installation
============

Composer: ``composer require as/as-freelancer-theme``.
Classic: install from TER and activate in the Extension Manager.
Requires TYPO3 v14 and PHP 8.2+; ``fluid_styled_content`` is a dependency,
EXT:seo, EXT:form and EXT:impexp are recommended.

Demo content (automatic)
========================

On first activation TYPO3 imports ``Initialisation/data.xml`` (impexp):
a demo page tree (Home, About, Services, Portfolio, Pricing, Blog, Contact)
with filled content elements, plus a site configuration with the
``as/as-freelancer-theme`` set assigned. Replace the placeholder identity
(Alex Carter) in **Site Settings** and the dummy copy in the page tree.
If you already run a site, check the Sites module afterwards and keep only
the site configuration you need.

Demo content (CLI, repeatable)
==============================

The import runs only once. To seed later, or into an existing tree::

   vendor/bin/typo3 as-freelancer:seed-demo
   vendor/bin/typo3 as-freelancer:seed-demo --parent-page=42 --force

Then point a site configuration at the new Home page, add the set
``as/as-freelancer-theme`` as dependency and clear caches.

Manual setup
============

Create a root page, add a site configuration, add the set
**AS Freelancer Theme** as dependency, pick a Freelancer backend layout per
page and adjust Site Settings.
