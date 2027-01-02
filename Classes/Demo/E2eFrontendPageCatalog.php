<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

/**
 * Frontend paths rendered for Playwright layout checks (file:// typo3-html snapshots).
 *
 * @internal
 */
final class E2eFrontendPageCatalog
{
    public const NEWS_DETAIL_SLUG = '10-website-mistakes-costing-you-clients';
    public const PROJECT_DETAIL_SLUG = 'nordic-roast-coffee';
    public const PROJECT_DETAIL_SLUG_DE = 'nordic-roast-kaffee';

    public const PROJECT_DETAIL_SLUG_FR = 'nordic-roast-cafe-specialite';

    /**
     * @return list<array{id: string, path: string, status: int}>
     */
    public static function cases(): array
    {
        $cases = [];
        $languageBases = [
            'en' => '',
            'de' => '/de',
            'fr' => '/fr',
        ];
        $pageKeys = [
            'home' => '',
            'about' => null,
            'services' => null,
            'portfolio' => null,
            'pricing' => null,
            'blog' => null,
            'contact' => null,
            'elements' => null,
            'imprint' => null,
            'privacy' => null,
        ];

        foreach ($languageBases as $lang => $base) {
            foreach ($pageKeys as $key => $_) {
                $slug = DemoPageCatalog::slugFor($key, match ($lang) {
                    'de' => 1,
                    'fr' => 2,
                    default => 0,
                });
                $path = $base . $slug;
                if ($path === '') {
                    $path = $lang === 'en' ? '/' : $base . '/';
                }
                $cases[] = [
                    'id' => $lang . '-' . $key,
                    'path' => $path,
                    'status' => 200,
                ];
            }
        }

        $detailByLang = [
            'en' => [
                ['id' => 'en-news-detail', 'path' => self::newsDetailPath('en', self::NEWS_DETAIL_SLUG), 'status' => 200],
                ['id' => 'en-project-detail', 'path' => '/portfolio/' . self::PROJECT_DETAIL_SLUG, 'status' => 200],
            ],
            'de' => [
                ['id' => 'de-news-detail', 'path' => self::newsDetailPath('de', DemoSeoCatalog::newsSlug(self::NEWS_DETAIL_SLUG, 1)), 'status' => 200],
                ['id' => 'de-project-detail', 'path' => '/de/portfolio/' . self::projectDetailSlug('de'), 'status' => 200],
            ],
            'fr' => [
                ['id' => 'fr-news-detail', 'path' => self::newsDetailPath('fr', DemoSeoCatalog::newsSlug(self::NEWS_DETAIL_SLUG, 2)), 'status' => 200],
                ['id' => 'fr-project-detail', 'path' => '/fr/portfolio/' . self::projectDetailSlug('fr'), 'status' => 200],
            ],
        ];
        foreach ($detailByLang as $rows) {
            foreach ($rows as $row) {
                $cases[] = $row;
            }
        }

        foreach ($languageBases as $lang => $base) {
            $cases[] = [
                'id' => $lang . '-not-found',
                'path' => $base . '/asft-e2e-missing-page-' . $lang,
                'status' => 404,
            ];
        }

        return $cases;
    }

    private static function projectDetailSlug(string $lang): string
    {
        return match ($lang) {
            'de' => DemoSeoCatalog::projectSlug(self::PROJECT_DETAIL_SLUG, 1),
            'fr' => DemoSeoCatalog::projectSlug(self::PROJECT_DETAIL_SLUG, 2),
            default => self::PROJECT_DETAIL_SLUG,
        };
    }

    private static function newsDetailPath(string $lang, string $articleSlug): string
    {
        $langId = match ($lang) {
            'de' => 1,
            'fr' => 2,
            default => 0,
        };
        $prefix = match ($lang) {
            'de' => '/de',
            'fr' => '/fr',
            default => '',
        };

        return $prefix . DemoPageCatalog::slugFor('blog_detail', $langId) . '/' . $articleSlug;
    }
}