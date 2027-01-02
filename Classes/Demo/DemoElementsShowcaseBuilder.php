<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Rebuilds the /elements editor showcase with every theme and styled core content type.
 */
final class DemoElementsShowcaseBuilder
{
    public const VERSION = 4;

    public const REGISTRY_KEY = 'as_freelancer_theme:elementsShowcaseVersion';

    private int $elementsPageUid = 0;

    private int $rootUid = 0;

    /** @var array<string, int> */
    private array $pageMap = [];

    /** @var array<string, int> */
    private array $fileMap = [];

    private int $now = 0;

    private int $sorting = 0;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly StorageRepository $storageRepository,
        private readonly DemoFormProvisioningService $formProvisioningService,
    ) {}

    /**
     * @param array<string, int> $pageMap
     */
    public function rebuild(int $elementsPageUid, int $rootUid, array $pageMap): void
    {
        $this->elementsPageUid = $elementsPageUid;
        $this->rootUid = $rootUid;
        $this->pageMap = $pageMap;
        $this->now = time();
        $this->sorting = 100;
        $this->fileMap = $this->importDemoImages();

        $this->softDeleteExistingContent();

        $contactUid = (int)($pageMap['contact'] ?? $rootUid);
        $portfolioUid = (int)($pageMap['portfolio'] ?? $contactUid);
        $projectsFolder = (int)($pageMap['projects_folder'] ?? 0);
        $aboutUid = (int)($pageMap['about'] ?? 0);
        $servicesUid = (int)($pageMap['services'] ?? 0);
        $menuPages = implode(',', array_values(array_filter([$aboutUid, $servicesUid])));

        $privacyUid = (int)($pageMap['privacy'] ?? $pageMap['imprint'] ?? 0);
        $this->formProvisioningService->ensureAllStorageForms($privacyUid);
        $formFlex = $this->formFlexform(DemoFormProvisioningService::STORAGE_IDENTIFIER);

        $this->labelHeader('asft_hero — Hero band');
        $heroUid = $this->insertCe([
            'CType' => 'asft_hero',
            'colPos' => 0,
            'tx_asft_badge' => 'Editor showcase',
            'header' => 'Theme',
            'tx_asft_rotating_words' => 'elements, containers, layouts',
            'tx_asft_header_line2' => 'on one reference page.',
            'bodytext' => '<p>Every AS Freelancer Theme content type and styled TYPO3 element lives here so editors can compare variants before publishing.</p>',
            'tx_asft_link_label' => 'View portfolio →',
            'tx_asft_link' => 't3://page?uid=' . $portfolioUid,
            'tx_asft_link2_label' => 'Contact',
            'tx_asft_link2' => 't3://page?uid=' . $contactUid,
            'tx_asft_marquee' => 'Hero, Grids, Pricing, FAQ, Stats, Blog cards',
            'image' => 0,
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($heroUid, [
            'title' => '18+',
            'subtitle' => 'Theme blocks',
        ]);
        $this->insertItem($heroUid, [
            'title' => '6',
            'subtitle' => 'Grid layouts',
        ]);

        $this->labelHeader('asft_services — Service cards');
        $servicesCe = $this->insertCe([
            'CType' => 'asft_services',
            'colPos' => 0,
            'subheader' => 'Capabilities',
            'header' => 'Service cards',
            'header_layout' => 2,
            'bodytext' => '<p>Inline items render as icon-free cards with tags and short copy.</p>',
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($servicesCe, [
            'title' => 'Web Design',
            'bodytext' => 'Layouts, components and art direction aligned to your brand.',
            'tags' => 'UI/UX, Figma',
        ]);
        $this->insertItem($servicesCe, [
            'title' => 'TYPO3 Builds',
            'bodytext' => 'Structured content, multilingual routing and editor-friendly workflows.',
            'tags' => 'TYPO3, PHP',
        ]);

        $this->labelHeader('asft_projects — Project grid');
        $projectsCe = $this->insertCe([
            'CType' => 'asft_projects',
            'colPos' => 0,
            'subheader' => 'Portfolio',
            'header' => 'Manual project cards',
            'tx_asft_show_filters' => 1,
            'tx_asft_item_limit' => 2,
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($projectsCe, [
            'title' => 'Lumen Studio',
            'subtitle' => 'Brand site for a photography studio',
            'category' => 'web',
            'category_label' => 'Websites',
            'image' => isset($this->fileMap['proj1.jpg']) ? 1 : 0,
            'link' => 't3://page?uid=' . $contactUid,
            'link_label' => 'Case study',
        ], 'proj1.jpg');
        $this->insertItem($projectsCe, [
            'title' => 'Northwind Coffee',
            'subtitle' => 'E-commerce with +64% online sales',
            'category' => 'shop',
            'category_label' => 'E-commerce',
            'image' => isset($this->fileMap['blog1.jpg']) ? 1 : 0,
            'link' => 't3://page?uid=' . $contactUid,
            'link_label' => 'View project',
        ], 'blog1.jpg');

        $this->labelHeader('asft_stats — KPI cards (default band)');
        $statsDefault = $this->insertCe([
            'CType' => 'asft_stats',
            'colPos' => 0,
            'subheader' => 'Metrics',
            'header' => 'Default stat cards',
            'header_layout' => 2,
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($statsDefault, [
            'title' => '120+',
            'subtitle' => 'Projects delivered',
            'bodytext' => 'End-to-end launches for agencies and product teams.',
            'tags' => '★',
            'featured' => 0,
        ]);
        $this->insertItem($statsDefault, [
            'title' => '98%',
            'subtitle' => 'Client satisfaction',
            'bodytext' => 'Based on post-project surveys.',
            'tags' => '✓',
            'featured' => 0,
        ]);

        $this->labelHeader('asft_stats — KPI cards (dark band + violet card)');
        $statsDark = $this->insertCe([
            'CType' => 'asft_stats',
            'colPos' => 0,
            'frame_class' => 'asft-dark',
            'subheader' => 'Variant',
            'header' => 'Dark band with highlighted metric',
            'header_layout' => 2,
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($statsDark, [
            'title' => '8',
            'subtitle' => 'Years in TYPO3',
            'bodytext' => 'Structured content, multilingual routing, editor workflows.',
            'tags' => '⚡',
            'featured' => 1,
        ]);
        $this->insertItem($statsDark, [
            'title' => '40+',
            'subtitle' => 'Retainer clients',
            'bodytext' => 'Ongoing design and development partnerships.',
            'tags' => '◆',
            'featured' => 0,
        ]);

        $this->labelHeader('asft_testimonials — Quotes');
        $testimonials = $this->insertCe([
            'CType' => 'asft_testimonials',
            'colPos' => 0,
            'subheader' => 'Social proof',
            'header' => 'Client testimonials',
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($testimonials, [
            'bodytext' => 'Alex rebuilt our site and enquiries doubled in the first month. Fast, honest, brilliant.',
            'title' => 'Sarah Miller',
            'subtitle' => 'Lumen Studio',
        ]);
        $this->insertItem($testimonials, [
            'bodytext' => 'The rare freelancer who designs beautifully and ships clean TYPO3 code.',
            'title' => 'Jonas Weber',
            'subtitle' => 'Northwind Coffee',
        ]);

        $this->labelHeader('asft_pricing — Pricing tiers');
        $pricing = $this->insertCe([
            'CType' => 'asft_pricing',
            'colPos' => 0,
            'subheader' => 'Packages',
            'header' => 'Pricing tables',
            'bodytext' => '<p>Two demo plans below — mark one plan as featured for the violet outline.</p>',
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($pricing, [
            'title' => 'Starter',
            'subtitle' => 'For landing pages & small sites',
            'category' => '€490',
            'category_label' => 'one-time',
            'bodytext' => "5-page website\nMobile-first design\nContact form\nBasic SEO",
            'featured' => 0,
            'link_label' => 'Choose Starter',
            'link' => 't3://page?uid=' . $contactUid,
        ]);
        $this->insertItem($pricing, [
            'title' => 'Business',
            'subtitle' => 'For growing companies',
            'category' => '€1,490',
            'category_label' => 'one-time',
            'bodytext' => "Up to 15 pages\nCMS training\nSEO + speed tuning\n30 days support",
            'featured' => 1,
            'tags' => 'Most popular',
            'link_label' => 'Choose Business',
            'link' => 't3://page?uid=' . $contactUid,
        ]);

        $this->labelHeader('asft_faq — FAQ accordion');
        $faq = $this->insertCe([
            'CType' => 'asft_faq',
            'colPos' => 0,
            'header' => 'Frequently asked questions',
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($faq, [
            'title' => 'How long does a website take?',
            'bodytext' => '<p>Most business sites launch in 2–4 weeks. Shops and custom builds take 4–8 weeks depending on scope.</p>',
        ]);
        $this->insertItem($faq, [
            'title' => 'Can I edit content myself?',
            'bodytext' => '<p>Yes — you receive a CMS training session and structured content elements for every section.</p>',
        ]);

        $this->labelHeader('asft_blog — Manual article cards');
        $blog = $this->insertCe([
            'CType' => 'asft_blog',
            'colPos' => 0,
            'subheader' => 'Journal',
            'header' => 'Blog teaser cards',
            'tx_asft_item_limit' => 2,
            'tx_asft_items' => 2,
        ]);
        $this->insertItem($blog, [
            'title' => 'Design tokens in TYPO3',
            'category_label' => 'Design',
            'bodytext' => '<p>How we map CSS variables to editor-friendly fields without a page builder.</p>',
            'image' => isset($this->fileMap['blog1.jpg']) ? 1 : 0,
            'link_label' => 'Read article',
            'link' => 't3://page?uid=' . (int)($pageMap['blog'] ?? $contactUid),
        ], 'blog1.jpg');
        $this->insertItem($blog, [
            'title' => 'Core Web Vitals checklist',
            'category_label' => 'Performance',
            'bodytext' => '<p>Image sizing, font loading and lazy GSAP triggers that keep scores above 95.</p>',
            'image' => isset($this->fileMap['blog2.jpg']) ? 1 : 0,
            'link_label' => 'Read article',
            'link' => 't3://page?uid=' . (int)($pageMap['blog'] ?? $contactUid),
        ], 'blog2.jpg');

        $this->labelHeader('asft_cta — Call to action (default)');
        $this->insertCe([
            'CType' => 'asft_cta',
            'colPos' => 0,
            'subheader' => 'Ready when you are',
            'header' => 'Let’s build your next launch',
            'bodytext' => '<p>Book a short intro call — I reply within one business day.</p>',
            'tx_asft_link_label' => 'Start a project →',
            'tx_asft_link' => 't3://page?uid=' . $contactUid,
            'tx_asft_link2_label' => 'See pricing',
            'tx_asft_link2' => 't3://page?uid=' . (int)($pageMap['pricing'] ?? $contactUid),
        ]);

        $this->labelHeader('asft_cta — Call to action (dark band)');
        $this->insertCe([
            'CType' => 'asft_cta',
            'colPos' => 0,
            'frame_class' => 'asft-dark',
            'subheader' => 'Variant',
            'header' => 'Dark CTA band',
            'bodytext' => '<p>Use the frame class <em>asft-dark</em> for high-contrast footer-style banners.</p>',
            'tx_asft_link_label' => 'Email Alex',
            'tx_asft_link' => 't3://page?uid=' . $contactUid,
        ]);

        $this->seedContainers();
        $this->seedStyledCoreTypes($formFlex, $menuPages);
    }

    private function seedContainers(): void
    {
        $this->labelHeader('asft_section — Section container');
        $sectionUid = $this->insertCe([
            'CType' => 'asft_section',
            'colPos' => 0,
            'header' => 'Section wrapper',
            'subheader' => 'Container',
            'tx_asft_children_1' => 1,
        ]);
        $this->insertCe([
            'CType' => 'text',
            'colPos' => 201,
            'header' => 'Section column',
            'bodytext' => '<p>Nested elements inherit spacing from the section container.</p>',
            'tx_container_parent' => $sectionUid,
        ], 100);

        foreach ([2, 3, 4, 5, 6] as $cols) {
            $cType = 'asft_grid' . $cols;
            $this->labelHeader($cType . ' — ' . $cols . '-column grid');
            $fields = [
                'CType' => $cType,
                'colPos' => 0,
                'header' => $cols . '-column grid',
                'subheader' => 'Container',
            ];
            for ($c = 1; $c <= min(3, $cols); $c++) {
                $fields['tx_asft_children_' . $c] = 1;
            }
            $gridUid = $this->insertCe($fields);
            for ($c = 1; $c <= $cols; $c++) {
                $this->insertCe([
                    'CType' => 'text',
                    'colPos' => 200 + $c,
                    'header' => 'Column ' . $c,
                    'bodytext' => '<p>Grid column ' . $c . ' content.</p>',
                    'tx_container_parent' => $gridUid,
                ], $c * 100);
            }
        }

        $this->labelHeader('asft_accordion — Accordion container');
        $accordionUid = $this->insertCe([
            'CType' => 'asft_accordion',
            'colPos' => 0,
            'header' => 'Accordion panels',
            'subheader' => 'Container',
            'tx_asft_children_1' => 2,
        ]);
        $this->insertFaqChild($accordionUid, 'What belongs in an accordion?', 'Use FAQ-style text children with the themed markup so the plus icon stays accessible.');
        $this->insertFaqChild($accordionUid, 'Can I nest theme elements?', 'Yes — drop any classic or theme element into the panel column.');

        $this->labelHeader('asft_tabs — Tabs container');
        $tabsUid = $this->insertCe([
            'CType' => 'asft_tabs',
            'colPos' => 0,
            'header' => 'Tabbed columns',
            'subheader' => 'Container',
            'tx_asft_children_1' => 1,
            'tx_asft_children_2' => 1,
            'tx_asft_children_3' => 1,
        ]);
        foreach ([201 => 'Overview', 202 => 'Deliverables', 203 => 'Timeline'] as $colPos => $tabTitle) {
            $this->insertCe([
                'CType' => 'text',
                'colPos' => $colPos,
                'header' => $tabTitle,
                'bodytext' => '<p>' . $tabTitle . ' tab content for editors.</p>',
                'tx_container_parent' => $tabsUid,
            ], 100);
        }

        $this->labelHeader('asfreelancertheme_projectlist — Extbase project list');
        $this->insertCe([
            'CType' => 'asfreelancertheme_projectlist',
            'colPos' => 0,
            'header' => 'Speaking URL project list',
            'header_layout' => 100,
            'subheader' => 'Plugin',
            'pages' => $this->pageMap['projects_folder'] ?? '',
            'tx_asft_show_filters' => 1,
            'tx_asft_item_limit' => 0,
        ]);
    }

    private function seedStyledCoreTypes(string $formFlex, string $menuPages): void
    {
        $this->labelHeader('header — Styled headline');
        $this->insertCe([
            'CType' => 'header',
            'colPos' => 0,
            'subheader' => 'Intro',
            'header' => 'Styled header element',
            'header_layout' => 2,
        ]);

        $this->labelHeader('text — Rich text');
        $this->insertCe([
            'CType' => 'text',
            'colPos' => 0,
            'header' => 'Body copy',
            'bodytext' => '<p>The Text element uses the theme RTE preset with comfortable line length and link styles.</p>',
        ]);

        $this->labelHeader('textmedia — Image below text');
        $textmediaBelow = $this->insertCe([
            'CType' => 'textmedia',
            'colPos' => 0,
            'header' => 'Image below content',
            'bodytext' => '<p>Default media position stacks the image under the paragraph. Add FAL images in the backend to preview gallery layout here.</p>',
            'imageorient' => 8,
            'image' => 0,
        ]);

        $this->labelHeader('textmedia — Image beside text');
        $this->insertCe([
            'CType' => 'textmedia',
            'colPos' => 0,
            'header' => 'Image to the right',
            'bodytext' => '<p>Use media orientation to place the asset beside copy on wide screens (orientation 17 in this demo row).</p>',
            'imageorient' => 17,
            'image' => 0,
        ]);

        $this->labelHeader('image — Media element');
        $this->insertCe([
            'CType' => 'image',
            'colPos' => 0,
            'header' => 'Standalone image',
            'bodytext' => '<p>Attach one or more images via the Images tab — this seed row keeps the slot empty for CI rendering.</p>',
            'image' => 0,
        ]);

        $this->labelHeader('html — Custom markup');
        $this->insertCe([
            'CType' => 'html',
            'colPos' => 0,
            'header' => 'HTML snippet',
            'bodytext' => '<p class="asft-demo-html"><strong>HTML element</strong> — use for embeds, SVG badges or semantic markup.</p>',
        ]);

        $this->labelHeader('bullets — Bullet list');
        $this->insertCe([
            'CType' => 'bullets',
            'colPos' => 0,
            'header' => 'Checklist',
            'bullets_type' => 0,
            'bodytext' => "Editor-friendly structured content\nSelf-hosted fonts and scripts\nAccessible accordion markup\nMultilingual site routing",
        ]);

        $this->labelHeader('table — Data table');
        $this->insertCe([
            'CType' => 'table',
            'colPos' => 0,
            'header' => 'Comparison table',
            'bodytext' => '<table><thead><tr><th>Plan</th><th>Pages</th><th>Support</th></tr></thead><tbody><tr><td>Starter</td><td>5</td><td>Email</td></tr><tr><td>Business</td><td>15</td><td>30 days</td></tr></tbody></table>',
        ]);

        $this->labelHeader('uploads — File list');
        $this->insertCe([
            'CType' => 'uploads',
            'colPos' => 0,
            'header' => 'Downloads',
            'bodytext' => '<p>Link PDFs or assets via the Media tab to render a download list.</p>',
            'media' => 0,
        ]);

        if ($menuPages !== '') {
            $this->labelHeader('menu_subpages — Subpage menu');
            $this->insertCe([
                'CType' => 'menu_subpages',
                'colPos' => 0,
                'header' => 'Section navigation',
                'pages' => $menuPages,
            ]);

            $this->labelHeader('menu_pages — Selected pages');
            $this->insertCe([
                'CType' => 'menu_pages',
                'colPos' => 0,
                'header' => 'Curated page links',
                'pages' => $menuPages,
            ]);
        }

        $this->labelHeader('form_formframework — Contact form');
        $this->insertCe([
            'CType' => 'form_formframework',
            'colPos' => 0,
            'header' => 'Form Framework plugin',
            'header_layout' => 100,
            'pi_flexform' => $formFlex,
        ]);

    }

    private function softDeleteExistingContent(): void
    {
        $now = $this->now;
        $pageUid = $this->elementsPageUid;
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $uids = $qb
            ->select('uid')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $pageUid),
                $qb->expr()->eq('sys_language_uid', 0)
            )
            ->executeQuery()
            ->fetchFirstColumn();
        foreach ($uids as $uid) {
            $ceConn->update('tt_content', ['deleted' => 1, 'tstamp' => $now], ['uid' => (int)$uid]);
        }

        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $itemConn->update('tx_asft_item', ['deleted' => 1, 'tstamp' => $now], ['pid' => $pageUid]);
    }

    private function labelHeader(string $title): void
    {
        $this->insertCe([
            'CType' => 'header',
            'colPos' => 0,
            'subheader' => 'Theme element',
            'header' => $title,
            'header_layout' => 3,
        ]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function insertCe(array $fields, ?int $childSorting = null): int
    {
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $sorting = $childSorting ?? $this->sorting;
        if ($childSorting === null) {
            $this->sorting += 100;
        }
        $row = array_merge([
            'pid' => $this->elementsPageUid,
            'tstamp' => $this->now,
            'crdate' => $this->now,
            'sys_language_uid' => 0,
            'deleted' => 0,
            'sorting' => $sorting,
            'frame_class' => 'default',
            'header_layout' => 0,
            'colPos' => 0,
        ], $fields);
        $conn->insert('tt_content', $row);
        return (int)$conn->lastInsertId();
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function insertItem(int $ceUid, array $fields, ?string $imageFile = null): void
    {
        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $sorting = (int)($fields['sorting'] ?? 0);
        if ($sorting <= 0) {
            $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
            $qb->getRestrictions()->removeAll();
            $sorting = (int)$qb->selectLiteral('MAX(sorting) AS s')->from('tx_asft_item')->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('uid_foreign', $ceUid)
            )->executeQuery()->fetchOne();
            $sorting = max(100, $sorting + 100);
        }
        unset($fields['sorting']);
        $itemConn->insert('tx_asft_item', array_merge([
            'pid' => $this->elementsPageUid,
            'tstamp' => $this->now,
            'crdate' => $this->now,
            'sorting' => $sorting,
            'sys_language_uid' => 0,
            'deleted' => 0,
            'uid_foreign' => $ceUid,
            'tablename' => 'tt_content',
            'fieldname' => 'tx_asft_items',
        ], $fields));
        $itemUid = (int)$itemConn->lastInsertId();
        if ($imageFile !== null && isset($this->fileMap[$imageFile]) && $itemUid > 0) {
            $this->attachImage($imageFile, $itemUid, 'tx_asft_item', 'image');
        }
    }

    private function insertFaqChild(int $parentUid, string $title, string $text): void
    {
        $bodytext = '<div class="faq-item"><button type="button" class="q" aria-expanded="false"><span>'
            . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</span><span class="faq-plus" aria-hidden="true">+</span></button><div class="a"><div class="rte"><p>'
            . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</p></div></div></div>';
        $this->insertCe([
            'CType' => 'text',
            'colPos' => 201,
            'header' => '',
            'header_layout' => 100,
            'bodytext' => $bodytext,
            'tx_container_parent' => $parentUid,
        ], 100);
    }

    private function attachImage(string $fileName, int $recordUid, string $table, string $field): void
    {
        if (!isset($this->fileMap[$fileName])) {
            return;
        }
        $refConn = $this->connectionPool->getConnectionForTable('sys_file_reference');
        $refConn->insert('sys_file_reference', [
            'pid' => $this->elementsPageUid,
            'tstamp' => $this->now,
            'crdate' => $this->now,
            'uid_local' => $this->fileMap[$fileName],
            'uid_foreign' => $recordUid,
            'tablenames' => $table,
            'fieldname' => $field,
            'sorting_foreign' => 1,
            'sys_language_uid' => 0,
        ]);
    }

    private function formFlexform(string $persistenceIdentifier): string
    {
        return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>'
            . '<T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
            . '<field index="settings.persistenceIdentifier"><value index="vDEF">'
            . htmlspecialchars($persistenceIdentifier, ENT_XML1)
            . '</value></field></language></sheet></data></T3FlexForms>';
    }

    /** @return array<string, int> */
    private function importDemoImages(): array
    {
        $sourceDir = ExtensionManagementUtility::extPath('as_freelancer_theme', 'Initialisation/Files/Demo/');
        $need = ['proj1.jpg', 'portrait.jpg', 'blog1.jpg', 'blog2.jpg'];
        $storage = null;
        foreach ($this->storageRepository->findAll() as $candidate) {
            if ($candidate->isDefault()) {
                $storage = $candidate;
                break;
            }
        }
        if ($storage === null) {
            return [];
        }
        $folder = $storage->hasFolder('as_freelancer_theme')
            ? $storage->getFolder('as_freelancer_theme')
            : $storage->createFolder('as_freelancer_theme');
        $map = [];
        foreach ($need as $name) {
            $src = $sourceDir . $name;
            if (!is_file($src)) {
                continue;
            }
            if ($storage->hasFileInFolder($name, $folder)) {
                $file = $storage->getFileInFolder($name, $folder);
            } else {
                $file = $storage->addFile($src, $folder, $name, DuplicationBehavior::REPLACE, false);
            }
            DemoFalRasterMetadata::ensureFromDiskFile($file, $src);
            $map[$name] = $file->getUid();
        }
        return $map;
    }
}