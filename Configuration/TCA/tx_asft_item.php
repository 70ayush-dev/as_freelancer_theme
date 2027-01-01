<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'as_freelancer_theme.backend:tx_asft_item',
        'label' => 'title',
        'label_alt' => 'subtitle,bodytext',
        'label_alt_force' => false,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'hideTable' => true,
        'sortby' => 'sorting',
        'delete' => 'deleted',
        'versioningWS' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'enablecolumns' => [
            'disabled' => 'hidden',
        ],
        'typeicon_classes' => [
            'default' => 'content-text',
        ],
        'security' => [
            'ignoreWebMountRestriction' => true,
            'ignoreRootLevelRestriction' => true,
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                title, subtitle, bodytext, tags, category, category_label,
                featured, link_label, link, image,
                --div--;core.form.tabs:access,
                hidden
            ',
        ],
    ],
    'columns' => [
        'uid_foreign' => [
            'config' => ['type' => 'passthrough'],
        ],
        'tablename' => [
            'config' => ['type' => 'passthrough'],
        ],
        'fieldname' => [
            'config' => ['type' => 'passthrough'],
        ],
        'hidden' => [
            'exclude' => true,
            'label' => 'core.general:LGL.enabled',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    [
                        'label' => '',
                        'invertStateDisplay' => true,
                    ],
                ],
            ],
        ],
        'title' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.title',
            'config' => [
                'type' => 'input',
                'size' => 50,
                'max' => 255,
            ],
        ],
        'subtitle' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.subtitle',
            'config' => [
                'type' => 'input',
                'size' => 50,
                'max' => 255,
            ],
        ],
        'bodytext' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.bodytext',
            'config' => [
                'type' => 'text',
                'rows' => 4,
                'cols' => 50,
            ],
        ],
        'tags' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.tags',
            'config' => [
                'type' => 'input',
                'size' => 50,
                'max' => 255,
            ],
        ],
        'category' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.category',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 100,
            ],
        ],
        'category_label' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.category_label',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 100,
            ],
        ],
        'featured' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.featured',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
            ],
        ],
        'link_label' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.link_label',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
            ],
        ],
        'link' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.link',
            'config' => [
                'type' => 'link',
                'size' => 40,
            ],
        ],
        'image' => [
            'label' => 'as_freelancer_theme.backend:tx_asft_item.image',
            'config' => [
                'type' => 'file',
                'allowed' => ['common-image-types'],
                'maxitems' => 1,
                'appearance' => [
                    'showPossibleLocalizationRecords' => true,
                ],
            ],
        ],
    ],
];
