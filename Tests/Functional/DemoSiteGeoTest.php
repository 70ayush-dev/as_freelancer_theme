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

final class DemoSiteGeoTest extends FunctionalTestCase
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
     * @return iterable<string, array{0: string}>
     */
    public static function robotsPathsProvider(): iterable
    {
        yield 'EN' => ['/robots.txt'];
        yield 'DE' => ['/de/robots.txt'];
        yield 'FR' => ['/fr/robots.txt'];
    }

    #[Test]
    #[DataProvider('robotsPathsProvider')]
    public function robotsTxtIsServedPerLanguage(string $path): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest($path));
        self::assertSame(200, $response->getStatusCode(), $path);
        $body = (string)$response->getBody();
        self::assertStringContainsString('User-agent:', $body);
        self::assertStringContainsString('Sitemap:', $body);
        self::assertStringContainsString('Allow: /', $body);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function llmsPathsProvider(): iterable
    {
        yield 'EN' => ['/llms.txt'];
        yield 'DE' => ['/de/llms.txt'];
        yield 'FR' => ['/fr/llms.txt'];
    }

    #[Test]
    #[DataProvider('llmsPathsProvider')]
    public function llmsTxtIsServedPerLanguage(string $path): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest($path));
        self::assertSame(200, $response->getStatusCode(), $path);
        $body = (string)$response->getBody();
        self::assertMatchesRegularExpression('/^#\s*Alex Carter/m', $body, $path);
        self::assertStringContainsString('Alex Carter', $body);
    }
}