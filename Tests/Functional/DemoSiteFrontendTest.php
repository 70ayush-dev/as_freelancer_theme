<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class DemoSiteFrontendTest extends FunctionalTestCase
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
        $tester = new CommandTester(GeneralUtility::makeInstance(SeedDemoCommand::class));
        $exitCode = $tester->execute([]);
        self::assertSame(0, $exitCode, 'Demo seed command must succeed: ' . $tester->getDisplay());

        $siteConfigFile = Environment::getConfigPath() . '/sites/as-freelancer/config.yaml';
        self::assertFileExists($siteConfigFile, 'Seed command must write site configuration');

        GeneralUtility::makeInstance(CacheManager::class)->flushCachesInGroup('system');
    }

    #[Test]
    public function demoSeedCreatesMultilingualSiteConfiguration(): void
    {
        $site = $this->get(SiteFinder::class)->getSiteByIdentifier('as-freelancer');
        self::assertSame('as-freelancer', $site->getIdentifier());

        $yaml = \Symfony\Component\Yaml\Yaml::parseFile(
            Environment::getConfigPath() . '/sites/as-freelancer/config.yaml'
        );
        self::assertGreaterThan(0, (int)($yaml['settings']['freelancer']['sitemap']['newsFolderPid'] ?? 0));
        $newsAtFolder = (int)$this->getConnectionPool()->getQueryBuilderForTable('tx_news_domain_model_news')
            ->count('uid')->from('tx_news_domain_model_news')->where(
                'deleted=0 AND pid=' . (int)$yaml['settings']['freelancer']['sitemap']['newsFolderPid']
            )->executeQuery()->fetchOne();
        self::assertGreaterThan(0, $newsAtFolder);
        self::assertGreaterThan(0, (int)($yaml['settings']['freelancer']['sitemap']['projectsFolderPid'] ?? 0));

        $bases = [];
        foreach ($site->getAllLanguages() as $language) {
            $bases[$language->getLocale()->getLanguageCode()] = (string)$language->getBase();
        }
        self::assertSame('/', $bases['en'] ?? '');
        self::assertSame('/de/', $bases['de'] ?? '');
        self::assertSame('/fr/', $bases['fr'] ?? '');

        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();
        $pageCount = (int)$queryBuilder->count('uid')->from('pages')->executeQuery()->fetchOne();
        self::assertGreaterThan(20, $pageCount);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function frontendRoutesProvider(): iterable
    {
        yield 'home EN' => ['/', 'Home'];
        yield 'home DE' => ['/de/', 'Über mich'];
        yield 'home FR' => ['/fr/', 'À propos'];
        yield 'about EN' => ['/about', 'About'];
        yield 'services EN' => ['/services', 'Services'];
        yield 'portfolio EN' => ['/portfolio', 'Portfolio'];
        yield 'portfolio detail' => ['/portfolio/nordic-roast-coffee', 'Nordic Roast'];
        yield 'pricing EN' => ['/pricing', 'Pricing'];
        yield 'blog EN' => ['/blog', 'Blog'];
        yield 'contact EN' => ['/contact', 'Contact'];
        yield 'sitemap' => ['/sitemap.xml', '<sitemapindex'];
    }

    #[Test]
    #[DataProvider('frontendRoutesProvider')]
    public function frontendRouteReturnsExpectedContent(string $path, string $marker): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest($path));
        self::assertSame(200, $response->getStatusCode(), 'Failed HTTP status for ' . $path);
        $body = (string)$response->getBody();
        self::assertStringContainsString($marker, $body);
    }
}