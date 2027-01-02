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

    private const STATIC_ORIGIN = 'https://demo.as-freelancer.test';

    private function inlineThemeAssets(string $html): string
    {
        $extRoot = dirname(__DIR__, 2);
        $outDir = $extRoot . '/Build/E2E/typo3-html';
        $assetsDir = $outDir . '/assets';
        if (!is_dir($assetsDir)) {
            mkdir($assetsDir, 0775, true);
        }
        $fontsDest = $outDir . '/Fonts';
        if (!is_dir($fontsDest)) {
            mkdir($fontsDest, 0775, true);
        }
        foreach (glob($extRoot . '/Resources/Public/Fonts/*.woff2') ?: [] as $fontFile) {
            $targetFont = $fontsDest . '/' . basename($fontFile);
            if (!is_file($targetFont) || filemtime($fontFile) > filemtime($targetFont)) {
                copy($fontFile, $targetFont);
            }
        }
        $fileadminDir = $outDir . '/fileadmin/as_freelancer_theme';
        if (!is_dir($fileadminDir)) {
            mkdir($fileadminDir, 0775, true);
        }
        $referenceAssets = $extRoot . '/Build/ReferenceDesign/demo/assets';
        foreach (glob($extRoot . '/Initialisation/Files/Demo/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [] as $image) {
            $base = basename($image);
            $targetImage = $fileadminDir . '/' . $base;
            if (!is_file($targetImage) || filemtime($image) > filemtime($targetImage)) {
                copy($image, $targetImage);
            }
            $assetImage = $assetsDir . '/' . $base;
            $sourceForAsset = is_file($referenceAssets . '/' . $base)
                ? $referenceAssets . '/' . $base
                : $image;
            if (!is_file($assetImage) || filemtime($sourceForAsset) > filemtime($assetImage)) {
                copy($sourceForAsset, $assetImage);
            }
        }
        $copy = static function (string $extRelative) use ($extRoot, $assetsDir): string {
            $source = $extRoot . '/' . str_replace('/', DIRECTORY_SEPARATOR, ltrim($extRelative, '/'));
            if (!is_file($source)) {
                return '';
            }
            $base = basename($extRelative);
            $target = $assetsDir . '/' . $base;
            if (!is_file($target) || filemtime($source) > filemtime($target)) {
                copy($source, $target);
            }
            return 'assets/' . $base;
        };

        $html = preg_replace_callback(
            '#href="typo3conf/ext/as_freelancer_theme/([^"?]+)(?:\?[^"]*)?"#',
            static function (array $m) use ($copy): string {
                $asset = $copy($m[1]);
                return $asset !== '' ? 'href="' . $asset . '"' : $m[0];
            },
            $html
        ) ?? $html;
        $html = preg_replace_callback(
            '#src="typo3conf/ext/as_freelancer_theme/([^"?]+)(?:\?[^"]*)?"#',
            static function (array $m) use ($copy): string {
                $asset = $copy($m[1]);
                return $asset !== '' ? 'src="' . $asset . '"' : $m[0];
            },
            $html
        ) ?? $html;

        $html = preg_replace(
            '#<link([^>]+)href="/([^"]*)"#',
            '<link$1href="' . self::STATIC_ORIGIN . '/$2"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#<meta property="og:url" content="/([^"]*)"#',
            '<meta property="og:url" content="' . self::STATIC_ORIGIN . '/$1"',
            $html
        ) ?? $html;
        $html = str_replace('"url":"/', '"url":"' . self::STATIC_ORIGIN . '/', $html);
        $html = preg_replace(
            '#src="fileadmin/as_freelancer_theme/([^"]+)"#',
            'src="assets/$1"',
            $html
        ) ?? $html;

        $html = preg_replace('/\s(?:width|height)="\\d+"/', '', $html) ?? $html;

        return $html;
    }
}