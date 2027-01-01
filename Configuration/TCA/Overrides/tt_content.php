<?php
defined('TYPO3') or die();
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: Hero', 'value' => 'asft_hero', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_hero'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/Hero.xml', 'asft_hero');

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: Services', 'value' => 'asft_services', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_services'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/Services.xml', 'asft_services');

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: Projects', 'value' => 'asft_projects', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_projects'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/Projects.xml', 'asft_projects');

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: Stats', 'value' => 'asft_stats', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_stats'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/Stats.xml', 'asft_stats');

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: Testimonials', 'value' => 'asft_testimonials', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_testimonials'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/Testimonials.xml', 'asft_testimonials');

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: Pricing', 'value' => 'asft_pricing', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_pricing'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/Pricing.xml', 'asft_pricing');

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: FAQ', 'value' => 'asft_faq', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_faq'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/FAQ.xml', 'asft_faq');

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', ['label' => 'Freelancer: Call to action', 'value' => 'asft_cta', 'group' => 'freelancer', 'icon' => 'content-text']);
$GLOBALS['TCA']['tt_content']['types']['asft_cta'] = [
    'showitem' => '--div--;General, CType, header, subheader, bodytext, pi_flexform, --div--;Appearance, layout, space_before_class, space_after_class, --div--;Access, hidden, starttime, endtime',
];
ExtensionManagementUtility::addPiFlexFormValue('*', 'FILE:EXT:as_freelancer_theme/Configuration/FlexForms/Call to action.xml', 'asft_cta');

$GLOBALS['TCA']['tt_content']['columns']['CType']['config']['itemGroups']['freelancer'] = 'Freelancer Theme';
