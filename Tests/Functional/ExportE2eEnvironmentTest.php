<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Writes the functional test instance path for Playwright E2E (run before visual suite).
 */
final class ExportE2eEnvironmentTest extends FunctionalTestCase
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
        $documentRoot = $this->instancePath;
        file_put_contents($path, json_encode([
            'instancePath' => $this->instancePath,
            'documentRoot' => $documentRoot,
            'baseUrl' => 'http://127.0.0.1:8765',
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        self::assertFileExists($documentRoot . '/index.php');
        self::assertFileExists(Environment::getConfigPath() . '/sites/as-freelancer/config.yaml');
    }
}