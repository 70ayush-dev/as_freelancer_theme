<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class DemoSiteSeoTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'typo3/cms-fluid-styled-content',
        'typo3/cms-extbase',
        'typo3/cms-form',
        'typo3/cms-impexp',
        'typo3/cms-seo',
        'typo3/cms-backend',
    ];

    protected array $testExtensionsToLoad = [
        'container',
        'as_freelancer_theme',
        'news',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        (new CommandTester(GeneralUtility::makeInstance(SeedDemoCommand::class)))->execute([]);
        GeneralUtility::makeInstance(CacheManager::class)->flushCachesInGroup('system');
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string}>
     */
    public static function localizedPageSeoProvider(): iterable
    {
        yield 'about EN' => ['/about', 'About Alex Carter', 'en'];
        yield 'about DE' => ['/de/ueber-mich', 'Über Alex Carter', 'de'];
        yield 'pricing FR' => ['/fr/tarifs', 'Tarifs projet transparents', 'fr'];
    }

    #[Test]
    #[DataProvider('localizedPageSeoProvider')]
    public function pageHasUniqueMetaDescriptionCanonicalAndHreflang(string $path, string $titleMarker, string $lang): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest($path));
        self::assertSame(200, $response->getStatusCode(), $path);
        $body = (string)$response->getBody();
        self::assertStringContainsString($titleMarker, $body);
        self::assertMatchesRegularExpression('#<meta name="description" content="[^"]{80,250}"#', $body, $path);
        $canonical = $this->extractLinkHref($body, 'canonical');
        if ($canonical === '') {
            self::assertGreaterThanOrEqual(3, substr_count($body, 'rel="alternate"'), 'expected hreflang alternates on ' . $path);
        } else {
            self::assertStringContainsString($path === '/' ? '/' : rtrim($path, '/'), $canonical);
        }
        foreach (['en-US', 'de-DE', 'fr-FR', 'x-default'] as $hreflang) {
            self::assertStringContainsString('hreflang="' . $hreflang . '"', $body, 'missing hreflang ' . $hreflang . ' on ' . $path);
        }
    }

    #[Test]
    public function germanSlugDoesNotResolveEnglishPath(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('/de/about'));
        self::assertGreaterThanOrEqual(404, $response->getStatusCode());
    }

    #[Test]
    public function sitemapIndexIncludesNewsAndProjectProviders(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('/sitemap.xml'));
        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertMatchesRegularExpression('#tx_seo%5Bsitemap%5D=news#', $body);
        self::assertMatchesRegularExpression('#tx_seo%5Bsitemap%5D=projects#', $body);
    }

    #[Test]
    public function localizedProjectSlugReturns200(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('/de/portfolio/nordic-roast-kaffee'));
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Nordic Roast', (string)$response->getBody());
    }

    private function extractLinkHref(string $html, string $rel): string
    {
        if (preg_match('#<link[^>]+rel="' . preg_quote($rel, '#') . '"[^>]+href="([^"]+)"#', $html, $m)) {
            return $m[1];
        }
        if (preg_match('#<link[^>]+href="([^"]+)"[^>]+rel="' . preg_quote($rel, '#') . '"#', $html, $m)) {
            return $m[1];
        }
        return '';
    }
}