<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Renders seeded frontend HTML for Playwright (avoids brittle PHP built-in server + functional instance paths).
 */
final class RenderE2eTypo3HtmlTest extends FunctionalTestCase
{
    private const PAGES = [
        'home' => '/',
        'about' => '/about',
        'services' => '/services',
        'portfolio' => '/portfolio',
        'pricing' => '/pricing',
        'blog' => '/blog',
        'contact' => '/contact',
    ];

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
        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        GeneralUtility::makeInstance(CacheManager::class)->flushCachesInGroup('system');
    }

    #[Test]
    public function renderTypo3PagesForVisualRegression(): void
    {
        $outDir = dirname(__DIR__, 2) . '/Build/E2E/typo3-html';
        if (!is_dir($outDir)) {
            mkdir($outDir, 0775, true);
        }
        foreach (self::PAGES as $key => $path) {
            $response = $this->executeFrontendSubRequest(new InternalRequest($path));
            self::assertSame(200, $response->getStatusCode(), $path);
            $html = (string)$response->getBody();
            $html = $this->inlineThemeAssets($html);
            file_put_contents($outDir . '/' . $key . '.html', $html);
        }
        self::assertFileExists($outDir . '/home.html');
    }

    private function inlineThemeAssets(string $html): string
    {
        $extPublic = dirname(__DIR__, 2);
        $html = preg_replace_callback(
            '#href="(typo3conf/ext/as_freelancer_theme/([^"]+))(\?[^"]*)?"#',
            static function (array $m) use ($extPublic): string {
                $file = $extPublic . '/' . str_replace('/', DIRECTORY_SEPARATOR, $m[2]);
                if (!is_file($file)) {
                    return $m[0];
                }
                return 'href="file://' . $file . '"';
            },
            $html
        ) ?? $html;
        $html = preg_replace_callback(
            '#src="(typo3conf/ext/as_freelancer_theme/([^"]+))(\?[^"]*)?"#',
            static function (array $m) use ($extPublic): string {
                $file = $extPublic . '/' . str_replace('/', DIRECTORY_SEPARATOR, $m[2]);
                if (!is_file($file)) {
                    return $m[0];
                }
                return 'src="file://' . $file . '"';
            },
            $html
        ) ?? $html;
        return $html;
    }
}