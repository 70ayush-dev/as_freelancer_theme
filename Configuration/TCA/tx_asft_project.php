<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tx_asft_project',
        'label' => 'title',
        'label_alt' => 'client,year',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'sortby' => 'sorting',
        'delete' => 'deleted',
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'enablecolumns' => [
            'disabled' => 'hidden',
        ],
        'searchFields' => 'title,slug,teaser,description,client,services,category',
        'iconfile' => 'EXT:as_freelancer_theme/Resources/Public/Icons/tx-asft-project.svg',
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'types' => [
        '1' => [
            'showitem' => '
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,
                    title, slug,
                    --palette--;;projectMeta,
                    teaser, description, results,
                --div--;LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tab.media,
                    main_image, gallery_images,
                --div--;LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:tab.seo,
                    seo_title, seo_description, og_image,
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language,
                    --palette--;;language,
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,
                    hidden
            ',
        ],
    ],
    'palettes' => [
        'projectMeta' => [
            'showitem' => 'category, featured, --linebreak--, client, year, --linebreak--, services, link',
        ],
        'language' => [
            'showitem' => 'sys_language_uid, l10n_parent',
        ],
    ],
    'columns' => [
        'sys_language_uid' => ['config' => ['type' => 'language']],
        'l10n_parent' => [
            'displayCond' => 'FIELD:sys_language_uid:>:0',
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.l18n_parent',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [['label' => '', 'value' => 0]],
                'foreign_table' => 'tx_asft_project',
                'foreign_table_where' => 'AND {#tx_asft_project}.{#pid}=###CURRENT_PID### AND {#tx_asft_project}.{#sys_language_uid} IN (-1,0)',
                'default' => 0,
            ],
        ],
        'l10n_diffsource' => ['config' => ['type' => 'passthrough']],
        'l10n_source' => ['config' => ['type' => 'passthrough']],
        'hidden' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.visible',
            'config' => ['type' => 'check', 'renderType' => 'checkboxToggle', 'items' => [['label' => '', 'invertStateDisplay' => true]]],
        ],
        'title' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.title',
            'config' => ['type' => 'input', 'size' => 50, 'max' => 255, 'required' => true, 'eval' => 'trim'],
        ],
        'slug' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.slug',
            'config' => [
                'type' => 'slug',
                'size' => 50,
                'generatorOptions' => [
                    'fields' => ['title'],
                    'replacements' => ['/' => '-'],
                ],
                'fallbackCharacter' => '-',
                'eval' => 'uniqueInSite',
                'default' => '',
            ],
        ],
        'teaser' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.teaser',
            'config' => ['type' => 'text', 'rows' => 3, 'cols' => 50],
        ],
        'description' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.description',
            'config' => ['type' => 'text', 'enableRichtext' => true, 'richtextConfiguration' => 'as_freelancer_theme', 'rows' => 10, 'cols' => 50],
        ],
        'client' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.client',
            'config' => ['type' => 'input', 'size' => 30, 'max' => 255],
        ],
        'year' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.year',
            'config' => ['type' => 'input', 'size' => 10, 'max' => 32],
        ],
        'services' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.services',
            'config' => ['type' => 'input', 'size' => 40, 'max' => 255, 'placeholder' => 'Design, TYPO3, Animation'],
        ],
        'category' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.category',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.category.websites', 'value' => 'websites'],
                    ['label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.category.ecommerce', 'value' => 'ecommerce'],
                    ['label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.category.branding', 'value' => 'branding'],
                ],
                'default' => 'websites',
            ],
        ],
        'link' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.link',
            'config' => ['type' => 'link', 'size' => 40],
        ],
        'main_image' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.main_image',
            'config' => ['type' => 'file', 'allowed' => 'common-image-types', 'maxitems' => 1],
        ],
        'gallery_images' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.gallery_images',
            'config' => ['type' => 'file', 'allowed' => 'common-image-types', 'maxitems' => 12],
        ],
        'results' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.results',
            'description' => 'One metric per line, formatted as Value | Label (e.g. +64% | Conversion rate)',
            'config' => ['type' => 'text', 'rows' => 4, 'cols' => 50],
        ],
        'featured' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.featured',
            'config' => ['type' => 'check', 'renderType' => 'checkboxToggle'],
        ],
        'seo_title' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.seo_title',
            'config' => ['type' => 'input', 'size' => 50, 'max' => 255],
        ],
        'seo_description' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.seo_description',
            'config' => ['type' => 'text', 'rows' => 3, 'cols' => 50],
        ],
        'og_image' => [
            'label' => 'LLL:EXT:as_freelancer_theme/Resources/Private/Language/backend.xlf:project.og_image',
            'config' => ['type' => 'file', 'allowed' => 'common-image-types', 'maxitems' => 1],
        ],
    ],
];
