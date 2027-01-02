<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

/**
 * Canonical multilingual SEO metadata for demo pages (EN/DE/FR).
 *
 * @internal Demo seeding only.
 */
final class DemoSeoCatalog
{
    public const BRAND = 'Alex Carter';

    /**
     * @return array<string, mixed> columns for pages table (+ slug/title when seeding translations)
     */
    public static function page(string $key, int $languageId): array
    {
        $all = self::definitions();
        if (!isset($all[$key][$languageId])) {
            throw new \InvalidArgumentException(sprintf('Unknown demo SEO page "%s" language %d', $key, $languageId));
        }
        return self::withDefaults($all[$key][$languageId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function translationsFor(string $key): array
    {
        $out = [];
        foreach ([1, 2] as $langId) {
            $out[$langId] = self::page($key, $langId);
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function withDefaults(array $row): array
    {
        return array_merge([
            'canonical_link' => '',
            'no_index' => 0,
            'no_follow' => 0,
            'og_image' => 0,
            'twitter_image' => 0,
            'twitter_card' => 'summary_large_image',
        ], $row);
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private static function definitions(): array
    {
        return [
            'home' => [
                0 => [
                    'title' => 'Home',
                    'slug' => '/',
                    'nav_title' => 'Home',
                    'seo_title' => self::BRAND . ' — Freelance designer & TYPO3 developer',
                    'description' => 'Portfolio of ' . self::BRAND . ': multilingual TYPO3 v14 freelancer sites, animated case studies, services, pricing and GDPR contact — fast, accessible, editor-friendly.',
                    'og_title' => self::BRAND . ' — Freelance portfolio & TYPO3 builds',
                    'og_description' => 'Design-led TYPO3 v14 portfolio with EN/DE/FR demo, structured projects, news blog and privacy-first contact form.',
                    'twitter_title' => self::BRAND . ' — Freelancer portfolio theme demo',
                    'twitter_description' => 'Explore services, portfolio case studies, pricing and contact on a production-ready TYPO3 v14 freelancer site.',
                    'sitemap_changefreq' => 'weekly',
                    'sitemap_priority' => '1.0',
                ],
                1 => [
                    'title' => 'Startseite',
                    'slug' => '/',
                    'nav_title' => 'Start',
                    'seo_title' => self::BRAND . ' — Freelance-Designer & TYPO3-Entwickler',
                    'description' => 'Portfolio von ' . self::BRAND . ': mehrsprachige TYPO3-v14-Freelancer-Websites, Case Studies, Leistungen, Preise und DSGVO-Kontakt — schnell, barrierefrei, redaktionssicher.',
                    'og_title' => self::BRAND . ' — Freelancer-Portfolio & TYPO3-Projekte',
                    'og_description' => 'Design-orientiertes TYPO3-v14-Portfolio mit DE/EN/FR-Demo, strukturierten Projekten, Blog und datenschutzfreundlichem Formular.',
                    'twitter_title' => self::BRAND . ' — TYPO3-Freelancer-Demo',
                    'twitter_description' => 'Leistungen, Portfolio, Preise und Kontakt auf einer produktionsreifen mehrsprachigen Freelancer-Website.',
                    'sitemap_changefreq' => 'weekly',
                    'sitemap_priority' => '1.0',
                ],
                2 => [
                    'title' => 'Accueil',
                    'slug' => '/',
                    'nav_title' => 'Accueil',
                    'seo_title' => self::BRAND . ' — Designer freelance & développeur TYPO3',
                    'description' => 'Portfolio de ' . self::BRAND . ' : sites freelance TYPO3 v14 multilingues, études de cas, services, tarifs et contact RGPD — rapides, accessibles, faciles à éditer.',
                    'og_title' => self::BRAND . ' — Portfolio freelance & TYPO3',
                    'og_description' => 'Démo EN/DE/FR avec projets structurés, blog actu et formulaire respectueux de la vie privée sur TYPO3 v14.',
                    'twitter_title' => self::BRAND . ' — Démo thème freelance TYPO3',
                    'twitter_description' => 'Services, portfolio, tarifs et contact sur un site freelancer prêt pour la production.',
                    'sitemap_changefreq' => 'weekly',
                    'sitemap_priority' => '1.0',
                ],
            ],
            'about' => [
                0 => self::pageBlock('About', '/about', 'About', 'About ' . self::BRAND, 'Meet ' . self::BRAND . ', freelance designer and TYPO3 developer crafting fast multilingual portfolios, case studies and editor-friendly content models.', 'monthly', '0.8'),
                1 => self::pageBlock('Über mich', '/ueber-mich', 'Über mich', 'Über ' . self::BRAND, 'Lernen Sie ' . self::BRAND . ' kennen: Freelance-Designer und TYPO3-Entwickler für schnelle, mehrsprachige Portfolios und redaktionsfreundliche Websites.', 'monthly', '0.8'),
                2 => self::pageBlock('À propos', '/a-propos', 'À propos', 'À propos de ' . self::BRAND, 'Découvrez ' . self::BRAND . ', designer freelance et intégrateur TYPO3 pour des portfolios multilingues rapides et simples à administrer.', 'monthly', '0.8'),
            ],
            'services' => [
                0 => self::pageBlock('Services', '/services', 'Services', 'Freelance services — ' . self::BRAND, 'Web design, TYPO3 development, branding and SEO services by ' . self::BRAND . '. Structured content elements, performance tuning and multilingual delivery.', 'monthly', '0.9'),
                1 => self::pageBlock('Leistungen', '/leistungen', 'Leistungen', 'Leistungen von ' . self::BRAND, 'Webdesign, TYPO3-Entwicklung, Branding und SEO mit ' . self::BRAND . ': Content-Elemente, Performance und Mehrsprachigkeit aus einer Hand.', 'monthly', '0.9'),
                2 => self::pageBlock('Services', '/services', 'Services', 'Services freelance — ' . self::BRAND, 'Design web, développement TYPO3, branding et SEO avec ' . self::BRAND . ' : contenus structurés, performance et sites multilingues.', 'monthly', '0.9'),
            ],
            'portfolio' => [
                0 => self::pageBlock('Portfolio', '/portfolio', 'Work', 'Portfolio & case studies', 'Selected TYPO3 and design case studies by ' . self::BRAND . ': e-commerce, branding and editorial websites with speaking URLs and structured project records.', 'weekly', '0.9'),
                1 => self::pageBlock('Portfolio', '/portfolio', 'Projekte', 'Portfolio & Case Studies', 'Ausgewählte TYPO3- und Design-Projekte von ' . self::BRAND . ': Shops, Branding und Editorial-Websites mit sprechenden URLs und Projekt-Datensätzen.', 'weekly', '0.9'),
                2 => self::pageBlock('Portfolio', '/portfolio', 'Projets', 'Portfolio & études de cas', 'Études de cas TYPO3 et design par ' . self::BRAND . ' : e-commerce, branding et sites éditoriaux avec fiches projet structurées.', 'weekly', '0.9'),
            ],
            'pricing' => [
                0 => self::pageBlock('Pricing', '/pricing', 'Pricing', 'Transparent project pricing', 'Clear freelance pricing tiers for websites and TYPO3 retainers from ' . self::BRAND . '. Compare scopes, timelines and what is included before you send an inquiry.', 'monthly', '0.8'),
                1 => self::pageBlock('Preise', '/preise', 'Preise', 'Transparente Projektpreise', 'Klare Preisstufen für Websites und TYPO3-Retainer von ' . self::BRAND . '. Umfang, Zeitplan und Leistungen im Vergleich — vor der Anfrage.', 'monthly', '0.8'),
                2 => self::pageBlock('Tarifs', '/tarifs', 'Tarifs', 'Tarifs projet transparents', 'Forfaits freelance pour sites web et accompagnement TYPO3 avec ' . self::BRAND . '. Comparez périmètre, délais et livrables avant contact.', 'monthly', '0.8'),
            ],
            'blog' => [
                0 => self::pageBlock('Blog', '/blog', 'Blog', 'TYPO3 & design journal', 'Articles by ' . self::BRAND . ' on TYPO3 v14, performance, multilingual sites and editorial design — powered by structured news records.', 'weekly', '0.7'),
                1 => self::pageBlock('Blog', '/blog', 'Blog', 'TYPO3- & Design-Blog', 'Artikel von ' . self::BRAND . ' zu TYPO3 v14, Performance, Mehrsprachigkeit und Editorial Design — mit strukturierten News-Datensätzen.', 'weekly', '0.7'),
                2 => self::pageBlock('Blog', '/blog', 'Blog', 'Journal TYPO3 & design', 'Articles de ' . self::BRAND . ' sur TYPO3 v14, performance, sites multilingues et design éditorial — alimenté par EXT:news.', 'weekly', '0.7'),
            ],
            'contact' => [
                0 => self::pageBlock('Contact', '/contact', 'Contact', 'Start a project with ' . self::BRAND, 'Contact ' . self::BRAND . ' for TYPO3 websites and brand projects. GDPR contact form, honeypot protection and reply within one business day.', 'yearly', '0.7'),
                1 => self::pageBlock('Kontakt', '/kontakt', 'Kontakt', 'Projekt anfragen bei ' . self::BRAND, 'Kontakt zu ' . self::BRAND . ' für TYPO3- und Design-Projekte. DSGVO-Formular, Honeypot-Schutz und Antwort innerhalb eines Werktags.', 'yearly', '0.7'),
                2 => self::pageBlock('Contact', '/contact', 'Contact', 'Démarrer un projet avec ' . self::BRAND, 'Contactez ' . self::BRAND . ' pour sites TYPO3 et identité de marque. Formulaire RGPD, honeypot et réponse sous un jour ouvré.', 'yearly', '0.7'),
            ],
            'elements' => [
                0 => self::pageBlock('Elements', '/elements', 'Elements', 'Theme element showcase', 'Backend preview of AS Freelancer Theme content elements, containers and typography for editors.', 'monthly', '0.4'),
                1 => self::pageBlock('Elemente', '/elemente', 'Elemente', 'Theme-Bausteine', 'Übersicht der Content-Elemente, Container und Typografie des AS Freelancer Themes für Redakteure.', 'monthly', '0.4'),
                2 => self::pageBlock('Éléments', '/elements', 'Éléments', 'Vitrine des composants', 'Aperçu des éléments de contenu, conteneurs et typographie du thème AS Freelancer pour les éditeurs.', 'monthly', '0.4'),
            ],
            'imprint' => [
                0 => self::pageBlock('Imprint', '/imprint', 'Imprint', 'Legal imprint', 'Legal notice and publisher information for the ' . self::BRAND . ' freelancer portfolio demo. Replace with your own company details in the TYPO3 backend.', 'yearly', '0.3'),
                1 => self::pageBlock('Impressum', '/impressum', 'Impressum', 'Impressum', 'Impressum und Anbieterkennzeichnung der ' . self::BRAND . '-Demo. Bitte durch Ihre eigenen rechtlichen Angaben im TYPO3-Backend ersetzen.', 'yearly', '0.3'),
                2 => self::pageBlock('Mentions légales', '/mentions-legales', 'Mentions légales', 'Mentions légales', 'Mentions légales de la démo portfolio ' . self::BRAND . '. Remplacez par vos informations juridiques dans le backend TYPO3.', 'yearly', '0.3'),
            ],
            'privacy' => [
                0 => self::pageBlock('Privacy', '/privacy', 'Privacy', 'Privacy policy', 'Privacy policy for the ' . self::BRAND . ' demo: self-hosted fonts, no tracking cookies, and how contact form data is processed under GDPR.', 'yearly', '0.3'),
                1 => self::pageBlock('Datenschutz', '/datenschutz', 'Datenschutz', 'Datenschutzerklärung', 'Datenschutz der ' . self::BRAND . '-Demo: selbst gehostete Schriften, keine Tracking-Cookies und Verarbeitung der Kontaktanfrage nach DSGVO.', 'yearly', '0.3'),
                2 => self::pageBlock('Confidentialité', '/confidentialite', 'Confidentialité', 'Politique de confidentialité', 'Politique de confidentialité de la démo ' . self::BRAND . ' : polices auto-hébergées, sans traceurs et traitement du formulaire RGPD.', 'yearly', '0.3'),
            ],
            'blog_detail' => [
                0 => self::pageBlock('Article', '/blog/article', 'Article', 'Blog article detail', 'Reading view for EXT:news articles on the ' . self::BRAND . ' blog with speaking URLs, structured metadata and multilingual translations.', 'monthly', '0.5'),
                1 => self::pageBlock('Artikel', '/blog/artikel', 'Artikel', 'Blog-Artikel', 'Detailansicht für EXT:news-Artikel im Blog von ' . self::BRAND . ' mit sprechenden URLs und mehrsprachigen Übersetzungen.', 'monthly', '0.5'),
                2 => self::pageBlock('Article', '/blog/article', 'Article', 'Article de blog', 'Vue détail des articles EXT:news sur le blog de ' . self::BRAND . ' avec URLs parlantes et traductions multilingues.', 'monthly', '0.5'),
            ],
            'projects_folder' => [
                0 => self::folderSeo('Projects', '/projects-folder', 'noindex'),
                1 => self::folderSeo('Projekte', '/projects-folder', 'noindex'),
                2 => self::folderSeo('Projets', '/projects-folder', 'noindex'),
            ],
            'news_folder' => [
                0 => self::folderSeo('News', '/news-folder', 'noindex'),
                1 => self::folderSeo('News', '/news-folder', 'noindex'),
                2 => self::folderSeo('News', '/news-folder', 'noindex'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function pageBlock(
        string $title,
        string $slug,
        string $navTitle,
        string $seoTitle,
        string $description,
        string $changefreq,
        string $priority,
    ): array {
        return [
            'title' => $title,
            'slug' => $slug,
            'nav_title' => $navTitle,
            'seo_title' => $seoTitle,
            'description' => $description,
            'og_title' => $seoTitle,
            'og_description' => $description,
            'twitter_title' => $seoTitle,
            'twitter_description' => $description,
            'sitemap_changefreq' => $changefreq,
            'sitemap_priority' => $priority,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function projectSlug(string $englishSlug, int $languageId): string
    {
        $map = [
            'nordic-roast-coffee' => [1 => 'nordic-roast-kaffee', 2 => 'nordic-roast-cafe-specialite'],
            'kova-architecture-studio' => [1 => 'kova-architektur-buero', 2 => 'studio-architecture-kova'],
            'veloce-mobility-identity' => [1 => 'veloce-mobility-markenauftritt', 2 => 'identite-veloce-mobility'],
            'lumen-analytics-saas' => [1 => 'lumen-analytics-saas-plattform', 2 => 'plateforme-lumen-analytics'],
            'atelier-forma-editorial' => [1 => 'atelier-forma-magazin', 2 => 'atelier-forma-editorial'],
            'solis-botanical-skincare' => [1 => 'solis-botanische-hautpflege', 2 => 'solis-soins-botaniques'],
        ];
        if ($languageId === 0) {
            return $englishSlug;
        }
        return $map[$englishSlug][$languageId] ?? $englishSlug;
    }

    public static function newsSlug(string $englishSlug, int $languageId): string
    {
        $map = [
            'cookie-free-typo3-v14-performance' => [1 => 'cookie-freie-typo3-v14-performance', 2 => 'typo3-v14-sans-cookies-performance-mobile'],
            'structured-typo3-records-vs-page-builders' => [1 => 'strukturierte-typo3-datensaetze-statt-page-builder', 2 => 'enregistrements-typo3-structurels-sans-page-builder'],
            'editorial-serif-and-sans-font-pairings' => [1 => 'editoriale-serif-und-sans-kombinationen', 2 => 'paires-serif-sans-editoriales-sur-le-web'],
        ];
        if ($languageId === 0) {
            return $englishSlug;
        }
        return $map[$englishSlug][$languageId] ?? $englishSlug;
    }

    private static function folderSeo(string $title, string $slug, string $mode): array
    {
        return [
            'title' => $title,
            'slug' => $slug,
            'nav_title' => $title,
            'seo_title' => $title,
            'description' => 'Internal SysFolder for structured ' . strtolower($title) . ' records in the AS Freelancer Theme demo. Not shown in public navigation.',
            'og_title' => $title,
            'og_description' => 'SysFolder for demo content storage.',
            'twitter_title' => $title,
            'twitter_description' => 'SysFolder for demo content storage.',
            'sitemap_changefreq' => 'never',
            'sitemap_priority' => '0.0',
            'no_index' => $mode === 'noindex' ? 1 : 0,
        ];
    }
}