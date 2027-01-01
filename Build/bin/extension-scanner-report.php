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
    $extPath . 'Tests',
    $extPath . 'ext_localconf.php',
    $extPath . 'ext_tables.php',
];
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

echo json_encode(['count' => count($all), 'findings' => $all], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
exit(count($all) > 0 ? 1 : 0);