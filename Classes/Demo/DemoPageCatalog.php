<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

/**
 * Canonical demo page keys, default-language titles, and DE/FR page translation labels.
 */
final class DemoPageCatalog
{
    public const SITE_IDENTIFIER = 'as-freelancer';

    public const REGISTRY_DEMO_ROOT = 'as_freelancer_theme:demoRootPageUid';

    /** @var array<string, array{title: string, slug: string, backend_layout?: string, backend_layout_next_level?: string, nav_hide?: int, doktype?: int}> */
    public const PAGES = [
        'home' => [
            'title' => 'Home',
            'slug' => '/',
            'backend_layout' => 'pagets__freelancer_home',
            'backend_layout_next_level' => 'pagets__freelancer_default',
            'is_siteroot' => true,
        ],
        'about' => ['title' => 'About', 'slug' => '/about'],
        'services' => ['title' => 'Services', 'slug' => '/services'],
        'portfolio' => ['title' => 'Portfolio', 'slug' => '/portfolio'],
        'pricing' => ['title' => 'Pricing', 'slug' => '/pricing'],
        'blog' => ['title' => 'Blog', 'slug' => '/blog'],
        'contact' => ['title' => 'Contact', 'slug' => '/contact'],
        'elements' => ['title' => 'Elements', 'slug' => '/elements', 'nav_hide' => 1],
        'imprint' => ['title' => 'Imprint', 'slug' => '/imprint'],
        'privacy' => ['title' => 'Privacy', 'slug' => '/privacy'],
        'error' => [
            'title' => 'Page not found',
            'slug' => DemoErrorPageService::SLUG,
            'nav_hide' => 1,
        ],
        'blog_detail' => ['title' => 'Article', 'slug' => '/blog/article', 'nav_hide' => 1],
        'projects_folder' => ['title' => 'Projects', 'slug' => '/projects-folder', 'doktype' => 254, 'nav_hide' => 1],
        'news_folder' => ['title' => 'News', 'slug' => '/news-folder', 'doktype' => 254, 'nav_hide' => 1],
    ];

    /**
     * @return array<string, array<int, array{0: string, 1: string}>>
     */
    public static function pageTranslations(): array
    {
        return [
            'home' => [1 => ['Startseite', '/'], 2 => ['Accueil', '/']],
            'about' => [1 => ['Über mich', '/ueber-mich'], 2 => ['À propos', '/a-propos']],
            'services' => [1 => ['Leistungen', '/leistungen'], 2 => ['Services', '/services']],
            'portfolio' => [1 => ['Portfolio', '/portfolio'], 2 => ['Portfolio', '/portfolio']],
            'pricing' => [1 => ['Preise', '/preise'], 2 => ['Tarifs', '/tarifs']],
            'blog' => [1 => ['Blog', '/blog'], 2 => ['Blog', '/blog']],
            'contact' => [1 => ['Kontakt', '/kontakt'], 2 => ['Contact', '/contact']],
            'imprint' => [1 => ['Impressum', '/impressum'], 2 => ['Mentions légales', '/mentions-legales']],
            'privacy' => [1 => ['Datenschutz', '/datenschutz'], 2 => ['Confidentialité', '/confidentialite']],
            'blog_detail' => [1 => ['Artikel', '/blog/artikel'], 2 => ['Article', '/blog/article']],
            'elements' => [1 => ['Elemente', '/elemente'], 2 => ['Éléments', '/elements']],
            'projects_folder' => [1 => ['Projekte-Ordner', '/projects-folder'], 2 => ['Dossier projets', '/projects-folder']],
            'news_folder' => [1 => ['News-Ordner', '/news-folder'], 2 => ['Dossier actualités', '/news-folder']],
        ];
    }

    /**
     * Default export UIDs used in Initialisation/data.xml (impexp remaps on import).
     *
     * @return array<string, int>
     */
    public static function slugFor(string $pageKey, int $languageId): string
    {
        if ($languageId === 0) {
            return (string)(self::PAGES[$pageKey]['slug'] ?? '');
        }
        $translations = self::pageTranslations()[$pageKey] ?? null;
        if ($translations !== null && isset($translations[$languageId][1])) {
            return $translations[$languageId][1];
        }
        return (string)(self::PAGES[$pageKey]['slug'] ?? '');
    }

    public static function exportPageUids(): array
    {
        return [
            'home' => 1,
            'about' => 2,
            'services' => 3,
            'portfolio' => 4,
            'pricing' => 5,
            'blog' => 6,
            'contact' => 7,
            'imprint' => 8,
            'privacy' => 9,
            'blog_detail' => 10,
            'projects_folder' => 11,
            'news_folder' => 12,
        ];
    }
}