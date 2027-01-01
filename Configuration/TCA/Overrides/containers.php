<?php

declare(strict_types=1);

defined('TYPO3') or die();

use B13\Container\Tca\ContainerConfiguration;
use B13\Container\Tca\Registry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

if (!ExtensionManagementUtility::isLoaded('container')) {
    return;
}

$registry = GeneralUtility::makeInstance(Registry::class);
$appearance = '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:appearance, --palette--;;frames, --palette--;;appearanceLinks';
$access = '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language, --palette--;;language, --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access, --palette--;;hidden, --palette--;;access';

$patchShowitem = static function (string $cType) use ($appearance, $access): void {
    $GLOBALS['TCA']['tt_content']['types'][$cType]['showitem'] =
        '--palette--;;headers, --div--;LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:tab.container, '
        . $appearance . ', ' . $access;
};

$registry->configureContainer(
    (new ContainerConfiguration(
        'asft_section',
        'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tt_content.CType.asft_section.label',
        'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tt_content.CType.asft_section.description',
        [[['name' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:container.column1', 'colPos' => 201]]]
    ))
        ->setIcon('EXT:as_freelancer_theme/Resources/Public/Icons/ContentElements/asft-section.svg')
        ->setGroup('freelancer_container')
);
$patchShowitem('asft_section');

$registry->configureContainer(
    (new ContainerConfiguration(
        'asft_grid2',
        'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tt_content.CType.asft_grid2.label',
        'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tt_content.CType.asft_grid2.description',
        [[
            ['name' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:container.column1', 'colPos' => 201],
            ['name' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:container.column2', 'colPos' => 202],
        ]]
    ))
        ->setIcon('EXT:container/Resources/Public/Icons/container-2col.svg')
        ->setGroup('freelancer_container')
);
$patchShowitem('asft_grid2');

$registry->configureContainer(
    (new ContainerConfiguration(
        'asft_grid3',
        'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tt_content.CType.asft_grid3.label',
        'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tt_content.CType.asft_grid3.description',
        [[
            ['name' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:container.column1', 'colPos' => 201],
            ['name' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:container.column2', 'colPos' => 202],
            ['name' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:container.column3', 'colPos' => 203],
        ]]
    ))
        ->setIcon('EXT:container/Resources/Public/Icons/container-3col.svg')
        ->setGroup('freelancer_container')
);
$patchShowitem('asft_grid3');