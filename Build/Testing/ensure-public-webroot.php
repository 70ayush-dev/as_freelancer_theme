<?php

declare(strict_types=1);

$composerRoot = dirname(__DIR__, 2);
$public = $composerRoot . '/public';
$index = $public . '/index.php';
$source = $composerRoot . '/Build/Testing/index.php';

if (!is_file($index)) {
    if (!is_dir($public)) {
        mkdir($public, 0775, true);
    }
    if (!copy($source, $index)) {
        throw new RuntimeException('Could not install public/index.php for functional tests.');
    }
}