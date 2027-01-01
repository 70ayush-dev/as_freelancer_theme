<?php

declare(strict_types=1);

defined('TYPO3') or die();

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

/*
 * AS Freelancer Theme content elements + containers (Camino-style classic TCA)
 * plus Extbase Portfolio list/detail plugin (asfreelancertheme_projectlist).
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

$additionalColumns = [
    'tx_asft_items' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_items',
        'config' => [
            'type' => 'inline',
            'foreign_table' => 'tx_asft_item',
            'foreign_field' => 'uid_foreign',
            'foreign_table_field' => 'tablename',
            'foreign_match_fields' => [
                'fieldname' => 'tx_asft_items',
            ],
            'foreign_sortby' => 'sorting',
            'appearance' => [
                'collapseAll' => true,
                'expandSingle' => true,
                'useSortable' => true,
                'showPossibleLocalizationRecords' => true,
                'showAllLocalizationLink' => true,
                'newRecordLinkTitle' => 'as_freelancer_theme.backend:tt_content.tx_asft_items.add',
            ],
        ],
    ],
    'tx_asft_badge' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_badge',
        'config' => ['type' => 'input', 'size' => 40, 'max' => 255],
    ],
    'tx_asft_rotating_words' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_rotating_words',
        'description' => 'as_freelancer_theme.backend:tt_content.tx_asft_rotating_words.description',
        'config' => ['type' => 'input', 'size' => 50, 'max' => 255],
    ],
    'tx_asft_header_line2' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_header_line2',
        'config' => ['type' => 'input', 'size' => 40, 'max' => 255],
    ],
    'tx_asft_marquee' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_marquee',
        'description' => 'as_freelancer_theme.backend:tt_content.tx_asft_marquee.description',
        'config' => ['type' => 'input', 'size' => 60, 'max' => 500],
    ],
    'tx_asft_link_label' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_link_label',
        'config' => ['type' => 'input', 'size' => 30, 'max' => 255],
    ],
    'tx_asft_link' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_link',
        'config' => ['type' => 'link', 'size' => 35],
    ],
    'tx_asft_link2_label' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_link2_label',
        'config' => ['type' => 'input', 'size' => 30, 'max' => 255],
    ],
    'tx_asft_link2' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_link2',
        'config' => ['type' => 'link', 'size' => 35],
    ],
    'tx_asft_show_filters' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_show_filters',
        'config' => ['type' => 'check', 'renderType' => 'checkboxToggle'],
    ],
    'tx_asft_item_limit' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_item_limit',
        'description' => 'as_freelancer_theme.backend:tt_content.tx_asft_item_limit.description',
        'config' => ['type' => 'number', 'size' => 5, 'range' => ['lower' => 0, 'upper' => 50], 'default' => 0],
    ],
    'tx_asft_category' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_category',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [
                ['label' => 'as_freelancer_theme.backend:project.category.all', 'value' => ''],
                ['label' => 'as_freelancer_theme.backend:project.category.websites', 'value' => 'websites'],
                ['label' => 'as_freelancer_theme.backend:project.category.ecommerce', 'value' => 'ecommerce'],
                ['label' => 'as_freelancer_theme.backend:project.category.branding', 'value' => 'branding'],
            ],
            'default' => '',
        ],
    ],
    'tx_asft_container_parent' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_container_parent',
        'config' => ['type' => 'passthrough'],
    ],
    'tx_asft_container_column' => [
        'label' => 'as_freelancer_theme.backend:tt_content.tx_asft_container_column',
        'config' => ['type' => 'passthrough'],
    ],
];

$makeChildInline = static function (int $column, string $labelKey): array {
    return [
        'label' => 'as_freelancer_theme.backend:' . $labelKey,
        'config' => [
            'type' => 'inline',
            'foreign_table' => 'tt_content',
            'foreign_field' => 'tx_asft_container_parent',
            'foreign_match_fields' => [
                'tx_asft_container_column' => (string)$column,
            ],
            'foreign_sortby' => 'sorting',
            'appearance' => [
                'collapseAll' => true,
                'expandSingle' => true,
                'useSortable' => true,
                'showPossibleLocalizationRecords' => true,
                'showAllLocalizationLink' => true,
                'newRecordLinkTitle' => 'as_freelancer_theme.backend:container.addElement',
            ],
            'overrideChildTca' => [
                'columns' => [
                    'colPos' => ['config' => ['default' => 200 + $column]],
                ],
            ],
        ],
    ];
};

$additionalColumns['tx_asft_children_1'] = $makeChildInline(1, 'container.column1');
$additionalColumns['tx_asft_children_2'] = $makeChildInline(2, 'container.column2');
$additionalColumns['tx_asft_children_3'] = $makeChildInline(3, 'container.column3');

ExtensionManagementUtility::addTCAcolumns('tt_content', $additionalColumns);

$GLOBALS['TCA']['tt_content']['palettes']['asft_links'] = [
    'label' => 'as_freelancer_theme.backend:palette.links',
    'showitem' => 'tx_asft_link_label, tx_asft_link, --linebreak--, tx_asft_link2_label, tx_asft_link2',
];
$GLOBALS['TCA']['tt_content']['palettes']['asft_link_single'] = [
    'label' => 'as_freelancer_theme.backend:palette.sectionLink',
    'showitem' => 'tx_asft_link_label, tx_asft_link',
];

$appearance = '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:appearance, --palette--;;frames, --palette--;;appearanceLinks';
$access = '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:language, --palette--;;language, --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access, --palette--;;hidden, --palette--;;access';

$childOverride = static function (string $showitem, array $columns = []): array {
    return [
        'tx_asft_items' => [
            'config' => [
                'overrideChildTca' => [
                    'types' => ['0' => ['showitem' => $showitem . ', --div--;core.form.tabs:access, hidden']],
                    'columns' => $columns,
                ],
            ],
        ],
    ];
};

// 1. Hero + Profile card + Marquee
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_hero.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_hero.description',
        'value' => 'asft_hero',
        'icon' => 'asft-ce-hero',
        'group' => 'freelancer',
    ],
    'tx_asft_badge, header, tx_asft_rotating_words, tx_asft_header_line2, bodytext, --palette--;;asft_links, tx_asft_items, tx_asft_marquee, --div--;as_freelancer_theme.backend:tab.profile, image, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => array_merge(
            [
                'header' => ['label' => 'as_freelancer_theme.backend:hero.headerLine1'],
                'bodytext' => ['label' => 'as_freelancer_theme.backend:hero.lead', 'config' => ['enableRichtext' => true]],
                'image' => ['label' => 'as_freelancer_theme.backend:hero.portrait', 'config' => ['maxitems' => 1]],
            ],
            $childOverride('title, subtitle', [
                'title' => ['label' => 'as_freelancer_theme.backend:item.stat.value'],
                'subtitle' => ['label' => 'as_freelancer_theme.backend:item.stat.label'],
            ])
        ),
    ]
);

// 2. Services / Skills cards
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_services.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_services.description',
        'value' => 'asft_services',
        'icon' => 'asft-ce-services',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, bodytext, tx_asft_items, --palette--;;asft_link_single, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => $childOverride('title, bodytext, tags', [
            'title' => ['label' => 'as_freelancer_theme.backend:item.service.title'],
            'bodytext' => ['label' => 'as_freelancer_theme.backend:item.service.text'],
            'tags' => ['label' => 'as_freelancer_theme.backend:item.service.tags'],
        ]),
    ]
);

// 3. Projects / Portfolio grid (inline items)
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_projects.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_projects.description',
        'value' => 'asft_projects',
        'icon' => 'asft-ce-projects',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, bodytext, tx_asft_show_filters, tx_asft_item_limit, tx_asft_items, --palette--;;asft_link_single, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => $childOverride('title, subtitle, category, category_label, image, link', [
            'title' => ['label' => 'as_freelancer_theme.backend:item.project.title'],
            'subtitle' => ['label' => 'as_freelancer_theme.backend:item.project.subtitle'],
            'category' => ['label' => 'as_freelancer_theme.backend:item.project.category'],
            'category_label' => ['label' => 'as_freelancer_theme.backend:item.project.categoryLabel'],
            'image' => ['label' => 'as_freelancer_theme.backend:item.project.image'],
            'link' => ['label' => 'as_freelancer_theme.backend:item.project.link'],
        ]),
    ]
);

// 3b. Projects list & detail (Extbase plugin reading tx_asft_project records)
ExtensionUtility::registerPlugin(
    'AsFreelancerTheme',
    'ProjectList',
    'as_freelancer_theme.backend:tt_content.CType.asfreelancertheme_projectlist.label',
    'asft-ce-project-list',
    'freelancer',
    'as_freelancer_theme.backend:tt_content.CType.asfreelancertheme_projectlist.description'
);
$GLOBALS['TCA']['tt_content']['types']['asfreelancertheme_projectlist']['showitem'] =
    '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,
        --palette--;;general,
        --palette--;;headers, bodytext,
        pages, tx_asft_category, tx_asft_show_filters, tx_asft_item_limit,
        --palette--;;asft_link_single,
    ' . $appearance . ', ' . $access;

// 4. Stats / KPI counters
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_stats.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_stats.description',
        'value' => 'asft_stats',
        'icon' => 'asft-ce-stats',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, tx_asft_items, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => $childOverride('title, subtitle', [
            'title' => ['label' => 'as_freelancer_theme.backend:item.stat.value'],
            'subtitle' => ['label' => 'as_freelancer_theme.backend:item.stat.label'],
        ]),
    ]
);

// 5. Testimonials slider
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_testimonials.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_testimonials.description',
        'value' => 'asft_testimonials',
        'icon' => 'asft-ce-testimonials',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, bodytext, tx_asft_items, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => $childOverride('bodytext, title, subtitle', [
            'bodytext' => ['label' => 'as_freelancer_theme.backend:item.testimonial.quote'],
            'title' => ['label' => 'as_freelancer_theme.backend:item.testimonial.author'],
            'subtitle' => ['label' => 'as_freelancer_theme.backend:item.testimonial.role'],
        ]),
    ]
);

// 6. Pricing tiers
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_pricing.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_pricing.description',
        'value' => 'asft_pricing',
        'icon' => 'asft-ce-pricing',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, bodytext, tx_asft_items, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => $childOverride('title, subtitle, tags, bodytext, featured, category_label, link_label, link', [
            'title' => ['label' => 'as_freelancer_theme.backend:item.pricing.name'],
            'subtitle' => ['label' => 'as_freelancer_theme.backend:item.pricing.price'],
            'tags' => ['label' => 'as_freelancer_theme.backend:item.pricing.period'],
            'bodytext' => ['label' => 'as_freelancer_theme.backend:item.pricing.features'],
            'featured' => ['label' => 'as_freelancer_theme.backend:item.pricing.featured'],
            'category_label' => ['label' => 'as_freelancer_theme.backend:item.pricing.badge'],
            'link_label' => ['label' => 'as_freelancer_theme.backend:item.pricing.buttonLabel'],
            'link' => ['label' => 'as_freelancer_theme.backend:item.pricing.buttonLink'],
        ]),
    ]
);

// 7. FAQ accordion
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_faq.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_faq.description',
        'value' => 'asft_faq',
        'icon' => 'asft-ce-faq',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, bodytext, tx_asft_items, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => $childOverride('title, bodytext', [
            'title' => ['label' => 'as_freelancer_theme.backend:item.faq.question'],
            'bodytext' => ['label' => 'as_freelancer_theme.backend:item.faq.answer'],
        ]),
    ]
);

// 8. Blog / Latest articles teaser cards (optional lightweight alternative to EXT:news)
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_blog.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_blog.description',
        'value' => 'asft_blog',
        'icon' => 'asft-ce-blog',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, bodytext, tx_asft_item_limit, tx_asft_items, --palette--;;asft_link_single, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => $childOverride('title, category_label, bodytext, image, link_label, link', [
            'title' => ['label' => 'as_freelancer_theme.backend:item.blog.title'],
            'category_label' => ['label' => 'as_freelancer_theme.backend:item.blog.category'],
            'bodytext' => ['label' => 'as_freelancer_theme.backend:item.blog.excerpt'],
            'image' => ['label' => 'as_freelancer_theme.backend:item.blog.image'],
            'link_label' => ['label' => 'as_freelancer_theme.backend:item.blog.linkLabel'],
            'link' => ['label' => 'as_freelancer_theme.backend:item.blog.link'],
        ]),
    ]
);

// 9. CTA banner
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_cta.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_cta.description',
        'value' => 'asft_cta',
        'icon' => 'asft-ce-cta',
        'group' => 'freelancer',
    ],
    '--palette--;;headers, bodytext, --palette--;;asft_links, ' . $appearance . ', ' . $access,
    [
        'columnsOverrides' => [
            'bodytext' => ['config' => ['enableRichtext' => true]],
        ],
    ]
);

// 10-12. Containers (Section, 2-col grid, 3-col grid)
ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_section.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_section.description',
        'value' => 'asft_section',
        'icon' => 'asft-ce-section',
        'group' => 'freelancer_container',
    ],
    '--palette--;;headers, tx_asft_children_1, ' . $appearance . ', ' . $access
);

ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_grid2.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_grid2.description',
        'value' => 'asft_grid2',
        'icon' => 'asft-ce-grid2',
        'group' => 'freelancer_container',
    ],
    '--palette--;;headers, tx_asft_children_1, tx_asft_children_2, ' . $appearance . ', ' . $access
);

ExtensionManagementUtility::addRecordType(
    [
        'label' => 'as_freelancer_theme.backend:tt_content.CType.asft_grid3.label',
        'description' => 'as_freelancer_theme.backend:tt_content.CType.asft_grid3.description',
        'value' => 'asft_grid3',
        'icon' => 'asft-ce-grid3',
        'group' => 'freelancer_container',
    ],
    '--palette--;;headers, tx_asft_children_1, tx_asft_children_2, tx_asft_children_3, ' . $appearance . ', ' . $access
);
