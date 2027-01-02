<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

/**
 * Static site routes shared by seed command and import provisioning.
 */
final class DemoSiteRoutes
{
    private const ROBOTS_CONTENT = "User-agent: *\nAllow: /\nDisallow: /typo3/\nDisallow: /typo3conf/\nDisallow: /fileadmin/user_upload/_temp_/importexport\nSitemap: /sitemap.xml\n";

    /**
     * @return list<array<string, string>>
     */
    public static function forRootPage(int $rootPageUid): array
    {
        unset($rootPageUid);
        $routes = [
            [
                'route' => 'robots.txt',
                'type' => 'staticText',
                'content' => self::ROBOTS_CONTENT,
            ],
        ];
        foreach (['de', 'fr'] as $languagePrefix) {
            $routes[] = [
                'route' => $languagePrefix . '/robots.txt',
                'type' => 'staticText',
                'content' => self::ROBOTS_CONTENT,
            ];
        }

        return $routes;
    }
}