.. include:: /Includes.rst.txt

=============
Configuration
=============

Site Settings
=============

Name, role, tagline, email, location, availability, portrait image, social
URLs (LinkedIn/GitHub/Instagram), SEO description/OG image, dark-mode
default and animations on/off. Labels are provided in English and German
(``Configuration/Sets/Freelancer/labels.xlf`` / ``de.labels.xlf``).

Content elements
================

Hero, Services, Projects, Stats, Testimonials, Pricing, FAQ and Call to
action. List items are edited one per line in the FlexForm::

   Title | Text | Extra | Category

``Extra`` may contain a ``;`` separated list (service tags, pricing
features). The fourth field is the project category (filter buttons are
generated from it) or the word ``featured`` for a highlighted pricing
package. Hero items are the profile-card statistics; the hero also has a
secondary button and a marquee keyword list.

Containers
==========

Section, Grid (2 columns) and Grid (3 columns) group any elements -
including core text/textmedia/menu/form elements. Children are edited as
inline relations inside the container element; no extra extension is
needed. Install ``b13/container`` only if you prefer drag-and-drop nesting
in the page module.

Core elements, frames and spacing
=================================

fluid_styled_content elements (text, textmedia, header, menu_*, bullets,
table, uploads) and the EXT:form element are styled by the theme. The
Appearance tab works as in TYPO3 core: ``frame_class`` (default, ruler,
indent, none, plus theme bands *card surface*, *tinted* and *dark*),
``layout`` variants and ``space_before_class`` / ``space_after_class``
(extra-small, small, medium, large, extra-large).

Languages
=========

All UI text is translatable: ``Resources/Private/Language/locallang.xlf``
(frontend) and ``backend.xlf`` (TCA/FlexForm/backend layouts), each with a
German ``de.*`` file. Copy them into your site package to override wording.

CSS
===

Readable sources live in ``Resources/Public/Css/`` (``variables.css`` holds
the design tokens as CSS custom properties; then base, layout, components,
content-elements, forms, dark, responsive). TypoScript loads the minified
bundle ``theme.min.css``. After editing sources rebuild it::

   python3 Tools/build-css.py
