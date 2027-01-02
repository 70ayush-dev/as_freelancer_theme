<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Demo\E2eFrontendPageCatalog;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Schema\SchemaMigrator;
use TYPO3\CMS\Core\Database\Schema\SqlReader;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Package\PackageSetup;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Bootstraps extension:setup (impexp demo) and writes paths for Playwright + Lighthouse E2E.
 */
final class ExportE2eEnvironmentTest extends FunctionalTestCase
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

    private const STATIC_ORIGIN = 'https://demo.as-freelancer.test';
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
        if (!($GLOBALS['BE_USER'] ?? null) instanceof CommandLineUserAuthentication) {
            Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        }
        $GLOBALS['BE_USER']->backendCheckLogin();

        $sqlReader = GeneralUtility::makeInstance(SqlReader::class);
        $statements = $sqlReader->getCreateTableStatementArray($sqlReader->getTablesDefinitionString());
        $migrator = GeneralUtility::makeInstance(SchemaMigrator::class);
        $updateStatements = $migrator->getUpdateSuggestions($statements);
        $updateStatements = array_merge_recursive(...array_values($updateStatements));
        $selectedStatements = [];
        foreach (['add', 'change', 'create_table', 'change_table'] as $action) {
            if (empty($updateStatements[$action])) {
                continue;
            }
            $selectedStatements = array_merge(
                $selectedStatements,
                array_combine(
                    array_keys($updateStatements[$action]),
                    array_fill(0, count($updateStatements[$action]), true)
                )
            );
        }
        if ($selectedStatements !== []) {
            $migrator->migrate($statements, $selectedStatements);
        } else {
            $migrator->install($statements);
        }

        $packageManager = GeneralUtility::makeInstance(PackageManager::class);
        $package = $packageManager->getPackage('as_freelancer_theme');
        GeneralUtility::makeInstance(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);
        GeneralUtility::makeInstance(CacheManager::class)->flushCachesInGroup('system');
    }

    #[Test]
    public function exportPathsForPlaywright(): void
    {
        $path = dirname(__DIR__, 2) . '/Build/E2E/runtime-env.json';
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $documentRoot = Environment::getPublicPath();
        file_put_contents($path, json_encode([
            'instancePath' => $this->instancePath,
            'documentRoot' => $documentRoot,
            'baseUrl' => 'http://127.0.0.1:8765',
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        self::assertFileExists($documentRoot . '/index.php');
        self::assertFileExists(Environment::getConfigPath() . '/sites/as-freelancer/config.yaml');
    }

    #[Test]
    public function renderTypo3PagesForVisualRegression(): void
    {
        $outDir = dirname(__DIR__, 2) . '/Build/E2E/typo3-html';
        if (!is_dir($outDir)) {
            mkdir($outDir, 0775, true);
        }
        $cases = E2eFrontendPageCatalog::cases();
        $manifestDir = dirname(__DIR__, 2) . '/Build/E2E';
        file_put_contents(
            $manifestDir . '/page-manifest.json',
            json_encode($cases, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)
        );
        foreach ($cases as $case) {
            try {
                $response = $this->executeFrontendSubRequest(new InternalRequest((string)$case['path']));
            } catch (\Throwable $e) {
                self::fail('Frontend path ' . $case['path'] . ' (' . $case['id'] . '): ' . $e->getMessage());
            }
            $status = $response->getStatusCode();
            if ((int)$case['status'] === 404) {
                self::assertGreaterThanOrEqual(404, $status, (string)$case['path']);
            } else {
                self::assertSame(200, $status, (string)$case['path']);
            }
            $html = $this->inlineThemeAssets((string)$response->getBody());
            file_put_contents($outDir . '/' . $case['id'] . '.html', $html);
        }
        foreach (self::PAGES as $key => $path) {
            $src = $outDir . '/en-' . $key . '.html';
            if ($key === 'home') {
                $src = $outDir . '/en-home.html';
            }
            if (is_file($src)) {
                copy($src, $outDir . '/' . $key . '.html');
            } else {
                $response = $this->executeFrontendSubRequest(new InternalRequest($path));
                self::assertSame(200, $response->getStatusCode(), $path);
                file_put_contents($outDir . '/' . $key . '.html', $this->inlineThemeAssets((string)$response->getBody()));
            }
        }
        self::assertFileExists($outDir . '/home.html');
        self::assertFileExists($manifestDir . '/page-manifest.json');
    }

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
        $html = preg_replace_callback(
            '#src="(?:https?:)?/?typo3conf/ext/as_freelancer_theme/([^"?]+)(?:\?[^"]*)?"#',
            static function (array $m) use ($copy): string {
                $asset = $copy($m[1]);
                return $asset !== '' ? 'src="' . $asset . '"' : $m[0];
            },
            $html
        ) ?? $html;
        $html = preg_replace_callback(
            '#href="(?:https?:)?/?typo3conf/ext/as_freelancer_theme/([^"?]+)(?:\?[^"]*)?"#',
            static function (array $m) use ($copy): string {
                $asset = $copy($m[1]);
                return $asset !== '' ? 'href="' . $asset . '"' : $m[0];
            },
            $html
        ) ?? $html;

        $html = preg_replace(
            '#<meta property="og:url" content="/([^"]*)"#',
            '<meta property="og:url" content="' . self::STATIC_ORIGIN . '/$1"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#<meta property="og:url" content="http:/([^"]*)"#',
            '<meta property="og:url" content="' . self::STATIC_ORIGIN . '/$1"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#<link rel="canonical" href="http:/([^"]*)"#',
            '<link rel="canonical" href="' . self::STATIC_ORIGIN . '/$1"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#<link rel="alternate" hreflang="([^"]+)" href="http:/([^"]*)"#',
            '<link rel="alternate" hreflang="$1" href="' . self::STATIC_ORIGIN . '/$2"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#<link rel="canonical" href="/([^"]*)"#',
            '<link rel="canonical" href="' . self::STATIC_ORIGIN . '/$1"',
            $html
        ) ?? $html;
        $html = str_replace('"url":"/', '"url":"' . self::STATIC_ORIGIN . '/', $html);
        $html = preg_replace(
            '#src="(?:https?:)?/?fileadmin/as_freelancer_theme/([^"]+)"#',
            'src="assets/$1"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#href="(?:https?:)?/?fileadmin/as_freelancer_theme/([^"]+)"#',
            'href="assets/$1"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#href="http:/([^"]+)"#',
            'href="' . self::STATIC_ORIGIN . '/$1"',
            $html
        ) ?? $html;
        $html = preg_replace(
            '#src="http:/([^"]+)"#',
            'src="' . self::STATIC_ORIGIN . '/$1"',
            $html
        ) ?? $html;
        $html = preg_replace('/\s(?:width|height)="\\d+"/', '', $html) ?? $html;
        return $html;
    }
}