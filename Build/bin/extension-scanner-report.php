<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Install\ExtensionScanner\ExtensionScannerService;
use TYPO3\TestingFramework\Core\Testbase;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/Build/Testing/ensure-public-webroot.php';

$publicRoot = $root . '/public';
putenv('TYPO3_PATH_ROOT=' . $publicRoot);
$_ENV['TYPO3_PATH_ROOT'] = $publicRoot;
putenv('TYPO3_PATH_WEB=' . $publicRoot);
$_ENV['TYPO3_PATH_WEB'] = $publicRoot;

$testbase = new Testbase();
$testbase->defineOriginalRootPath();

$classLoader = require $root . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI, false);
$container = Bootstrap::init($classLoader);
$scanner = $container->get(ExtensionScannerService::class);

$extPath = dirname(__DIR__, 2) . '/';
$scanRoots = [
    $extPath . 'Classes',
    $extPath . 'Configuration',
    $extPath . 'ext_localconf.php',
];
// Tests/ is intentionally excluded from extension scanner CI (test-only helpers may use relaxed patterns).
if (is_file($extPath . 'ext_tables.php')) {
    $scanRoots[] = $extPath . 'ext_tables.php';
}
$files = [];
foreach ($scanRoots as $scanRoot) {
    if (is_file($scanRoot)) {
        $files[] = $scanRoot;
        continue;
    }
    if (is_dir($scanRoot)) {
        $files = array_merge($files, $scanner->findScannableFiles($scanRoot));
    }
}
$files = array_values(array_unique($files));
sort($files);
$all = [];
foreach ($files as $file) {
    $result = $scanner->scanFile($file);
    foreach ($result->getMatches() as $match) {
        $rel = ltrim(substr($file, strlen(rtrim($extPath, '/'))), '/');
        $all[] = [
            'file' => $rel,
            'line' => $match->getLine(),
            'indicator' => $match->getIndicator()->value,
            'matcher' => $match->getMatcher(),
            'message' => $match->getMessage(),
            'restFiles' => $match->getRestFiles(),
        ];
    }
}

usort($all, static fn(array $a, array $b): int => [$a['file'], $a['line']] <=> [$b['file'], $b['line']]);

$payload = ['count' => count($all), 'findings' => $all];
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

$baselinePath = dirname(__DIR__, 2) . '/Tests/Fixtures/extension-scanner-findings.json';
if (is_file($baselinePath)) {
    $baseline = json_decode((string)file_get_contents($baselinePath), true);
    if (is_array($baseline) && ($baseline['findings'] ?? null) === $all) {
        exit(0);
    }
}

exit(count($all) > 0 ? 1 : 0);