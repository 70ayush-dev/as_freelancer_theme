<?php

declare(strict_types=1);

use AS\AsFreelancerTheme\Controller\ProjectController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
    'AsFreelancerTheme',
    'ProjectList',
    [
        ProjectController::class => 'list, show',
    ],
    [],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);

$GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['as_freelancer_theme'] = 'EXT:as_freelancer_theme/Configuration/RTE/Default.yaml';

\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile(
    'as_freelancer_theme',
    'Configuration/TypoScript',
    'AS Freelancer Theme'
);
