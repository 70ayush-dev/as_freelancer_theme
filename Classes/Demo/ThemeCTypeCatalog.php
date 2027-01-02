<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

/**
 * Canonical list of theme-provided content types (for Elements showcase + tests).
 */
final class ThemeCTypeCatalog
{
    /** @return list<string> */
    public static function themeContentTypes(): array
    {
        return [
            'asft_hero',
            'asft_services',
            'asft_projects',
            'asft_stats',
            'asft_testimonials',
            'asft_pricing',
            'asft_faq',
            'asft_blog',
            'asft_cta',
            'asft_section',
            'asft_grid2',
            'asft_grid3',
            'asft_grid4',
            'asft_grid5',
            'asft_grid6',
            'asft_accordion',
            'asft_tabs',
            'asfreelancertheme_projectlist',
        ];
    }

    /** @return list<string> */
    public static function styledCoreContentTypes(): array
    {
        return [
            'header',
            'text',
            'textmedia',
            'image',
            'html',
            'bullets',
            'table',
            'uploads',
            'menu_subpages',
            'menu_pages',
            'form_formframework',
        ];
    }
}