<?php

declare(strict_types=1);

defined('TYPO3') or die();

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/*
 * AS Freelancer Theme content elements + containers.
 * All labels come from Resources/Private/Language/backend.xlf
 * (shorthand: as_freelancer_theme.backend:<key>), German in de.backend.xlf.
 */

ExtensionManagementUtility::addTcaSelectItemGroup(
    'tt_content',
    'CType',
    'freelancer',
    'as_freelancer_theme.backend:tt_content.group.freelancer',
    'before:default'
);
ExtensionManagementUtility::addTcaSelectItemGroup(
    'tt_content',
    'CType',
    'freelancer_container',
    'as_freelancer_theme.backend:tt_content.group.freelancer_container',
    'after:freelancer'
);

// ---------------------------------------------------------------- containers
// Plain-core containers: children are tt_content records linked by
// tx_asft_container_parent/column and edited as inline (IRRE) relations.
// No b13/container or gridelements needed (b13 is only suggested).
$containerColumns = [
    'tx_asft_container_parent' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_container_parent',
        'config' => ['type' => 'passthrough'],
    ],
    'tx_asft_container_column' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_container_column',
        'config' => ['type' => 'passthrough'],
    ],
];
foreach ([1, 2, 3] as $column) {
    $containerColumns['tx_asft_children_' . $column] = [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_children_' . $column,
        'config' => [
            'type' => 'inline',
            'foreign_table' => 'tt_content',
            'foreign_field' => 'tx_asft_container_parent',
            'foreign_match_fields' => ['tx_asft_container_column' => $column],
            'foreign_sortby' => 'sorting',
            'appearance' => [
                'collapseAll' => true,
                'expandSingle' => true,
                'useSortable' => true,
                'showPossibleLocalizationRecords' => true,
                'showAllLocalizationLink' => true,
                'showSynchronizationLink' => false,
                'enabledControls' => [
                    'info' => true,
                    'new' => true,
                    'dragdrop' => true,
                    'sort' => true,
                    'hide' => true,
                    'delete' => true,
                    'localize' => true,
                ],
            ],
            'behaviour' => [
                'allowLanguageSynchronization' => true,
            ],
            'overrideChildTca' => [
                'columns' => [
                    'colPos' => [
                        'config' => ['default' => 200 + $column],
                    ],
                    'tx_asft_container_column' => [
                        'config' => ['default' => $column],
                    ],
                ],
            ],
        ],
    ];
}
ExtensionManagementUtility::addTCAcolumns('tt_content', $containerColumns);

// ------------------------------------------------------------- element types
$appearance = '--div--;core.form.tabs:appearance, --palette--;;frames, --palette--;;appearanceLinks';
$access = '--div--;core.form.tabs:access, hidden, --palette--;;access';

$flexElements = [
    'asft_hero' => 'Hero',
    'asft_services' => 'Services',
    'asft_projects' => 'Projects',
    'asft_stats' => 'Stats',
    'asft_testimonials' => 'Testimonials',
    'asft_pricing' => 'Pricing',
    'asft_faq' => 'Faq',
    'asft_cta' => 'Cta',
];
foreach ($flexElements as $cType => $flexForm) {
    ExtensionManagementUtility::addRecordType(
        [
            'label' => 'as_freelancer_theme.backend:tt_content.CType.' . $cType . '.label',
            'description' => 'as_freelancer_theme.backend:tt_content.CType.' . $cType . '.description',
            'value' => $cType,
            'icon' => 'content-text',
            'group' => 'freelancer',
        ],
        '--palette--;;headers, bodytext, pi_flexform, ' . $appearance . ', ' . $access
    );
    ExtensionManagementUtility::addPiFlexFormValue(
        '*',
        'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/' . $flexForm . '.xml',
        $cType
    );
}

$containers = [
    'asft_section' => [1],
    'asft_grid2' => [1, 2],
    'asft_grid3' => [1, 2, 3],
];
foreach ($containers as $cType => $columns) {
    $childFields = implode(', ', array_map(
        static fn (int $column): string => 'tx_asft_children_' . $column,
        $columns
    ));
    ExtensionManagementUtility::addRecordType(
        [
            'label' => 'as_freelancer_theme.backend:tt_content.CType.' . $cType . '.label',
            'description' => 'as_freelancer_theme.backend:tt_content.CType.' . $cType . '.description',
            'value' => $cType,
            'icon' => 'content-header',
            'group' => 'freelancer_container',
        ],
        '--palette--;;headers, bodytext, ' . $childFields . ', ' . $appearance . ', ' . $access
    );
}
