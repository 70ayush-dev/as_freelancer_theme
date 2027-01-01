<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Command;

use AS\AsFreelancerTheme\Demo\DemoFormProvisioningService;
use AS\AsFreelancerTheme\Demo\DemoPageCatalog;
use AS\AsFreelancerTheme\Demo\DemoSeoCatalog;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(
    name: 'as-freelancer:seed-demo',
    description: 'Creates the full v1.0.0 AS Freelancer Theme demo site (containers, tx_asft_project records, EXT:news blog, EN/DE/FR translations).'
)]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly StorageRepository $storageRepository,
        private readonly SiteWriter $siteWriter,
        private readonly ConnectionPool $connectionPool,
        private readonly DemoFormProvisioningService $formProvisioningService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('parent-page', null, InputOption::VALUE_REQUIRED, 'Parent page UID (0 creates a new root page)', '0')
            ->addOption('site-base', null, InputOption::VALUE_REQUIRED, 'Site base URL for generated site config', '/')
            ->addOption('site-identifier', null, InputOption::VALUE_REQUIRED, 'Site identifier', 'as-freelancer')
            ->addOption('no-site', null, InputOption::VALUE_NONE, 'Skip writing site configuration');
    }

    /**
     * Public entry for tests and listeners (wraps Symfony command execution).
     */
    public function runSeed(InputInterface $input, OutputInterface $output): int
    {
        return $this->execute($input, $output);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!($GLOBALS['BE_USER'] ?? null) instanceof CommandLineUserAuthentication) {
            Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        }
        $GLOBALS['BE_USER']->backendCheckLogin();
        $io = new SymfonyStyle($input, $output);

        $extPath = ExtensionManagementUtility::extPath('as_freelancer_theme');
        $jsonPath = $extPath . 'Initialisation/demo-content.json';
        if (!is_file($jsonPath)) {
            $io->error('Missing demo-content.json at ' . $jsonPath);
            return Command::FAILURE;
        }
        $spec = json_decode((string)file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

        $fileMap = $this->importDemoImages($extPath . 'Initialisation/Files/Demo/');
        $io->text(sprintf('Imported %d demo images into FAL.', count($fileMap)));

        $parentPid = (int)$input->getOption('parent-page');
        $pageConn = $this->connectionPool->getConnectionForTable('pages');
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $projConn = $this->connectionPool->getConnectionForTable('tx_asft_project');
        $newsConn = $this->connectionPool->getConnectionForTable('tx_news_domain_model_news');
        $catConn = $this->connectionPool->getConnectionForTable('sys_category');
        $mmConn = $this->connectionPool->getConnectionForTable('sys_category_record_mm');
        $refConn = $this->connectionPool->getConnectionForTable('sys_file_reference');
        $now = time();

        $pageUids = [];
        $rootPageUid = 0;

        // 1. Create base pages from demo-content.json
        foreach ($spec['pages'] as $idx => $pageSpec) {
            $isRoot = ($idx === 0);
            $pid = $isRoot ? $parentPid : $rootPageUid;
            $pageKey = (string)$pageSpec['key'];
            $seo = DemoSeoCatalog::page($pageKey, 0);
            $uid = $this->createPage($pid, $this->pageRowFromSeo($seo, [
                'doktype' => 1,
                'backend_layout' => $pageSpec['backend_layout'] ?? 'pagets__freelancer_default',
                'backend_layout_next_level' => $pageSpec['backend_layout_next_level'] ?? '',
                'is_siteroot' => $isRoot && $parentPid === 0 ? 1 : 0,
                'nav_hide' => (int)($pageSpec['nav_hide'] ?? 0),
            ]), ($idx + 1) * 100);
            $pageUids[$pageSpec['key']] = $uid;
            if ($isRoot) {
                $rootPageUid = $uid;
            }
        }

        // 2. Create Article detail page (UID 10) + Projects SysFolder (UID 11) + News SysFolder (UID 12)
        $pageUids['blog_detail'] = $this->createPage($rootPageUid, $this->pageRowFromSeo(DemoSeoCatalog::page('blog_detail', 0), [
            'doktype' => 1,
            'backend_layout' => 'pagets__freelancer_default',
            'nav_hide' => 1,
        ]), 1000);

        $pageUids['projects_folder'] = $this->createPage($rootPageUid, $this->pageRowFromSeo(DemoSeoCatalog::page('projects_folder', 0), [
            'doktype' => 254,
            'backend_layout' => '',
            'backend_layout_next_level' => '',
            'nav_hide' => 1,
        ]), 1100);

        $pageUids['news_folder'] = $this->createPage($rootPageUid, $this->pageRowFromSeo(DemoSeoCatalog::page('news_folder', 0), [
            'doktype' => 254,
            'backend_layout' => '',
            'backend_layout_next_level' => '',
            'nav_hide' => 1,
        ]), 1200);

        // 3. Create DE (lang 1) and FR (lang 2) page translations with full SEO metadata
        foreach (array_keys(DemoPageCatalog::PAGES) as $key) {
            if (!isset($pageUids[$key]) || $key === 'projects_folder' || $key === 'news_folder') {
                continue;
            }
            $origUid = $pageUids[$key];
            $origRow = $pageConn->select(['*'], 'pages', ['uid' => $origUid])->fetchAssociative();
            if (!is_array($origRow)) {
                continue;
            }
            foreach (DemoSeoCatalog::translationsFor($key) as $langId => $seo) {
                $pageConn->insert('pages', array_merge($this->pageRowFromSeo($seo, [
                    'doktype' => (int)$origRow['doktype'],
                    'backend_layout' => (string)($origRow['backend_layout'] ?? ''),
                    'backend_layout_next_level' => (string)($origRow['backend_layout_next_level'] ?? ''),
                    'nav_hide' => (int)($origRow['nav_hide'] ?? 0),
                    'sorting' => (int)($origRow['sorting'] ?? 0),
                ]), [
                    'pid' => (int)$origRow['pid'],
                    'tstamp' => $now,
                    'crdate' => $now,
                    'hidden' => 0,
                    'sys_language_uid' => $langId,
                    'l10n_parent' => $origUid,
                    'l10n_source' => $origUid,
                ]));
            }
        }
        foreach (['projects_folder', 'news_folder'] as $folderKey) {
            if (!isset($pageUids[$folderKey])) {
                continue;
            }
            $origUid = $pageUids[$folderKey];
            $origRow = $pageConn->select(['*'], 'pages', ['uid' => $origUid])->fetchAssociative();
            if (!is_array($origRow)) {
                continue;
            }
            foreach ([1, 2] as $langId) {
                $seo = DemoSeoCatalog::page($folderKey, $langId);
                $pageConn->insert('pages', array_merge($this->pageRowFromSeo($seo, [
                    'doktype' => (int)$origRow['doktype'],
                    'nav_hide' => 1,
                    'sorting' => (int)($origRow['sorting'] ?? 0),
                ]), [
                    'pid' => (int)$origRow['pid'],
                    'tstamp' => $now,
                    'crdate' => $now,
                    'hidden' => 0,
                    'sys_language_uid' => $langId,
                    'l10n_parent' => $origUid,
                    'l10n_source' => $origUid,
                ]));
            }
        }

        $resolveLink = static function (string $link) use ($pageUids): string {
            if (str_starts_with($link, '@page:')) {
                $key = substr($link, 6);
                return isset($pageUids[$key]) ? 't3://page?uid=' . $pageUids[$key] : '';
            }
            return $link;
        };

        // 4. Seed 6 tx_asft_project records in Projects SysFolder (with EN + DE + FR!)
        $demoProjects = $this->getDemoProjects();
        $projSort = 100;
        foreach ($demoProjects as $proj) {
            $mainImgUid = $fileMap[$proj['image']] ?? 0;
            $galleryUids = array_values(array_filter(array_map(fn($f) => $fileMap[$f] ?? 0, $proj['gallery'])));
            $projConn->insert('tx_asft_project', [
                'pid' => $pageUids['projects_folder'],
                'tstamp' => $now,
                'crdate' => $now,
                'sorting' => $projSort,
                'sys_language_uid' => 0,
                'title' => $proj['title'],
                'slug' => $proj['slug'],
                'teaser' => $proj['teaser'],
                'description' => $proj['description'],
                'client' => $proj['client'],
                'year' => $proj['year'],
                'services' => $proj['services'],
                'category' => $proj['category'],
                'link' => $proj['link'],
                'results' => $proj['results'],
                'featured' => $proj['featured'] ? 1 : 0,
                'seo_title' => $proj['seo_title'] ?? ($proj['title'] . ' — Case Study | ' . DemoSeoCatalog::BRAND),
                'seo_description' => $proj['seo_description'] ?? $proj['teaser'],
                'main_image' => $mainImgUid ? 1 : 0,
                'gallery_images' => count($galleryUids),
            ]);
            $pUid = (int)$projConn->lastInsertId();
            if ($mainImgUid) {
                $this->attachFile($refConn, $pageUids['projects_folder'], $mainImgUid, $pUid, 'tx_asft_project', 'main_image', 1, $now, 0);
            }
            foreach ($galleryUids as $gi => $gUid) {
                $this->attachFile($refConn, $pageUids['projects_folder'], $gUid, $pUid, 'tx_asft_project', 'gallery_images', $gi + 1, $now, 0);
            }

            // DE (1) & FR (2) translations of project record
            foreach ([1 => 'de', 2 => 'fr'] as $langId => $lk) {
                $tr = $proj[$lk];
                $projConn->insert('tx_asft_project', [
                    'pid' => $pageUids['projects_folder'],
                    'tstamp' => $now,
                    'crdate' => $now,
                    'sorting' => $projSort,
                    'sys_language_uid' => $langId,
                    'l10n_parent' => $pUid,
                    'l10n_source' => $pUid,
                    'title' => $tr['title'],
                    'slug' => DemoSeoCatalog::projectSlug((string)$proj['slug'], $langId),
                    'teaser' => $tr['teaser'],
                    'description' => $tr['description'],
                    'client' => $proj['client'],
                    'year' => $proj['year'],
                    'services' => $proj['services'],
                    'category' => $proj['category'],
                    'link' => $proj['link'],
                    'results' => $tr['results'],
                    'featured' => $proj['featured'] ? 1 : 0,
                    'seo_title' => $tr['title'],
                    'seo_description' => $tr['teaser'],
                    'main_image' => $mainImgUid ? 1 : 0,
                    'gallery_images' => count($galleryUids),
                ]);
                $trProjUid = (int)$projConn->lastInsertId();
                if ($mainImgUid) {
                    $this->attachFile($refConn, $pageUids['projects_folder'], $mainImgUid, $trProjUid, 'tx_asft_project', 'main_image', 1, $now, $langId);
                }
                foreach ($galleryUids as $gi => $gUid) {
                    $this->attachFile($refConn, $pageUids['projects_folder'], $gUid, $trProjUid, 'tx_asft_project', 'gallery_images', $gi + 1, $now, $langId);
                }
            }
            $projSort += 100;
        }

        // 5. Seed 3 EXT:news categories + 3 news articles in News SysFolder (with EN + DE + FR!)
        $demoNews = $this->getDemoNews();
        foreach ($demoNews as $ni => $article) {
            $catConn->insert('sys_category', [
                'pid' => $pageUids['news_folder'],
                'tstamp' => $now,
                'crdate' => $now,
                'sorting' => ($ni + 1) * 100,
                'sys_language_uid' => 0,
                'title' => $article['category'],
            ]);
            $catUid = (int)$catConn->lastInsertId();

            $imgUid = $fileMap[$article['image']] ?? 0;
            $newsConn->insert('tx_news_domain_model_news', [
                'pid' => $pageUids['news_folder'],
                'tstamp' => $now,
                'crdate' => $now,
                'datetime' => $now - (($ni + 1) * 86400 * 7),
                'sys_language_uid' => 0,
                'title' => $article['title'],
                'path_segment' => $article['slug'],
                'alternative_title' => $article['seo_title'] ?? $article['title'],
                'description' => $article['meta_description'] ?? $article['teaser'],
                'teaser' => $article['teaser'],
                'bodytext' => $article['bodytext'],
                'author' => 'Alex Carter',
                'fal_media' => $imgUid ? 1 : 0,
                'categories' => 1,
            ]);
            $nUid = (int)$newsConn->lastInsertId();
            $mmConn->insert('sys_category_record_mm', [
                'uid_local' => $catUid,
                'uid_foreign' => $nUid,
                'tablenames' => 'tx_news_domain_model_news',
                'fieldname' => 'categories',
                'sorting' => 1,
                'sorting_foreign' => 1,
            ]);
            if ($imgUid) {
                $this->attachFile($refConn, $pageUids['news_folder'], $imgUid, $nUid, 'tx_news_domain_model_news', 'fal_media', 1, $now, 0, ['showinpreview' => 1]);
            }

            foreach ([1 => 'de', 2 => 'fr'] as $langId => $lk) {
                $tr = $article[$lk];
                $newsConn->insert('tx_news_domain_model_news', [
                    'pid' => $pageUids['news_folder'],
                    'tstamp' => $now,
                    'crdate' => $now,
                    'datetime' => $now - (($ni + 1) * 86400 * 7),
                    'sys_language_uid' => $langId,
                    'l10n_parent' => $nUid,
                    'l10n_source' => $nUid,
                    'title' => $tr['title'],
                    'path_segment' => DemoSeoCatalog::newsSlug((string)$article['slug'], $langId),
                    'alternative_title' => $tr['seo_title'] ?? $tr['title'],
                    'description' => $tr['meta_description'] ?? $tr['teaser'],
                    'teaser' => $tr['teaser'],
                    'bodytext' => $tr['bodytext'],
                    'author' => 'Alex Carter',
                    'fal_media' => $imgUid ? 1 : 0,
                    'categories' => 1,
                ]);
                $trNUid = (int)$newsConn->lastInsertId();
                if ($imgUid) {
                    $this->attachFile($refConn, $pageUids['news_folder'], $imgUid, $trNUid, 'tx_news_domain_model_news', 'fal_media', 1, $now, $langId, ['showinpreview' => 1]);
                }
            }
        }

        if (!empty($pageUids['contact'])) {
            $this->formProvisioningService->provisionContactForm((int)$pageUids['contact']);
        }

        // 6. Seed content elements on each page
        $ceCount = 0;
        $itemCount = 0;
        foreach ($spec['pages'] as $pageSpec) {
            $pageKey = $pageSpec['key'];
            $pid = $pageUids[$pageKey];
            $sorting = 100;

            // Special override for Portfolio page: use asfreelancertheme_projectlist reading Projects SysFolder!
            if ($pageKey === 'portfolio') {
                $ceUid = $this->insertCe($ceConn, $pid, [
                    'CType' => 'asfreelancertheme_projectlist',
                    'colPos' => 0,
                    'sorting' => 100,
                    'header' => 'Selected work & case studies',
                    'subheader' => 'Portfolio',
                    'bodytext' => 'Each project below is stored as a structured TYPO3 record with its own speaking detail page, gallery and results.',
                    'pages' => (string)$pageUids['projects_folder'],
                    'tx_asft_show_filters' => 1,
                    'tx_asft_item_limit' => 0,
                ], $now);
                $this->localizeCe($ceConn, $ceUid, $pid, 1, ['header' => 'Ausgewählte Projekte & Fallstudien', 'subheader' => 'Portfolio', 'bodytext' => 'Jedes Projekt ist ein strukturierter TYPO3-Datensatz mit eigener Detailseite, Galerie und Kennzahlen.'], $now);
                $this->localizeCe($ceConn, $ceUid, $pid, 2, ['header' => 'Projets sélectionnés & études de cas', 'subheader' => 'Portfolio', 'bodytext' => 'Chaque projet est stocké comme un enregistrement TYPO3 structuré avec sa page de détail, sa galerie et ses résultats.'], $now);
                $ceCount++;
                continue;
            }

            // Special override for Blog page: use EXT:news list plugin reading News SysFolder + linking to Article Detail page!
            if ($pageKey === 'blog') {
                $flex = $this->newsFlexForm($pageUids['news_folder'], $pageUids['blog_detail'], $pageUids['blog']);
                $ceUid = $this->insertCe($ceConn, $pid, [
                    'CType' => 'news_newsliststicky',
                    'colPos' => 0,
                    'sorting' => 100,
                    'header' => 'Notes on craft, TYPO3 & design',
                    'subheader' => 'Journal',
                    'pi_flexform' => $flex,
                ], $now);
                $this->localizeCe($ceConn, $ceUid, $pid, 1, ['header' => 'Notizen zu Handwerk, TYPO3 & Design', 'subheader' => 'Journal'], $now);
                $this->localizeCe($ceConn, $ceUid, $pid, 2, ['header' => 'Notes sur le design, TYPO3 et le web', 'subheader' => 'Journal'], $now);
                $ceCount++;
                continue;
            }

            // Special override for About page: build with Section + 2-Column Grid + 3-Column Grid containers!
            if ($pageKey === 'about') {
                $ceCount += $this->seedAboutContainers($ceConn, $pid, $now);
                continue;
            }

            // Standard pages from demo-content.json (Home, Services, Pricing, Contact, Imprint, Privacy)
            foreach ($pageSpec['elements'] ?? [] as $el) {
                $row = [
                    'CType' => $el['CType'],
                    'colPos' => (int)($el['colPos'] ?? 0),
                    'sorting' => $sorting,
                    'header' => $el['header'] ?? '',
                    'subheader' => $el['subheader'] ?? '',
                    'bodytext' => $el['bodytext'] ?? '',
                    'tx_asft_badge' => $el['tx_asft_badge'] ?? '',
                    'tx_asft_rotating_words' => $el['tx_asft_rotating_words'] ?? '',
                    'tx_asft_header_line2' => $el['tx_asft_header_line2'] ?? '',
                    'tx_asft_marquee' => $el['tx_asft_marquee'] ?? '',
                    'tx_asft_link_label' => $el['tx_asft_link_label'] ?? '',
                    'tx_asft_link' => $resolveLink((string)($el['tx_asft_link'] ?? '')),
                    'tx_asft_link2_label' => $el['tx_asft_link2_label'] ?? '',
                    'tx_asft_link2' => $resolveLink((string)($el['tx_asft_link2'] ?? '')),
                    'tx_asft_show_filters' => (int)($el['tx_asft_show_filters'] ?? 0),
                    'tx_asft_item_limit' => (int)($el['tx_asft_item_limit'] ?? 0),
                    'header_layout' => (int)($el['header_layout'] ?? 0),
                    'space_before_class' => $el['space_before_class'] ?? '',
                    'space_after_class' => $el['space_after_class'] ?? '',
                    'pi_flexform' => !empty($el['formPersistenceIdentifier'])
                        ? '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF"><field index="settings.persistenceIdentifier"><value index="vDEF">' . htmlspecialchars((string)$el['formPersistenceIdentifier'], ENT_XML1) . '</value></field></language></sheet></data></T3FlexForms>'
                        : ($el['pi_flexform'] ?? ''),
                    'image' => (!empty($el['image']) && isset($fileMap[$el['image']])) ? 1 : 0,
                ];
                $ceUid = $this->insertCe($ceConn, $pid, $row, $now);
                $ceCount++;

                if (!empty($el['image']) && isset($fileMap[$el['image']])) {
                    $this->attachFile($refConn, $pid, $fileMap[$el['image']], $ceUid, 'tt_content', 'image', 1, $now, 0);
                }

                // Inline items
                $items = $el['items'] ?? [];
                $itemSort = 100;
                $createdItems = [];
                foreach ($items as $it) {
                    $hasImg = !empty($it['image']) && isset($fileMap[$it['image']]);
                    $itemConn->insert('tx_asft_item', [
                        'pid' => $pid,
                        'tstamp' => $now,
                        'crdate' => $now,
                        'sorting' => $itemSort,
                        'sys_language_uid' => 0,
                        'uid_foreign' => $ceUid,
                        'tablename' => 'tt_content',
                        'fieldname' => 'tx_asft_items',
                        'title' => $it['title'] ?? '',
                        'subtitle' => $it['subtitle'] ?? '',
                        'bodytext' => $it['bodytext'] ?? '',
                        'tags' => $it['tags'] ?? '',
                        'category' => $it['category'] ?? '',
                        'category_label' => $it['category_label'] ?? '',
                        'featured' => (int)($it['featured'] ?? 0),
                        'link_label' => $it['link_label'] ?? '',
                        'link' => $resolveLink((string)($it['link'] ?? '')),
                        'image' => $hasImg ? 1 : 0,
                    ]);
                    $itemUid = (int)$itemConn->lastInsertId();
                    $createdItems[] = [$itemUid, $it, $itemSort, $hasImg];
                    if ($hasImg && $itemUid > 0) {
                        $this->attachFile($refConn, $pid, $fileMap[$it['image']], $itemUid, 'tx_asft_item', 'image', 1, $now, 0);
                    }
                    $itemSort += 100;
                    $itemCount++;
                }
                if ($items !== []) {
                    $ceConn->update('tt_content', ['tx_asft_items' => count($items)], ['uid' => $ceUid]);
                }

                // Create DE & FR localizations for every CE (with localized headline/badge/CTA)
                foreach ([1 => 'de', 2 => 'fr'] as $langId => $lk) {
                    $trCe = $this->translateCeFields($row, $lk);
                    $trCeUid = $this->localizeCe($ceConn, $ceUid, $pid, $langId, $trCe, $now);
                    if (!empty($el['image']) && isset($fileMap[$el['image']])) {
                        $this->attachFile($refConn, $pid, $fileMap[$el['image']], $trCeUid, 'tt_content', 'image', 1, $now, $langId);
                    }
                    foreach ($createdItems as [$origItemUid, $it, $iSort, $hasImg]) {
                        $itemConn->insert('tx_asft_item', [
                            'pid' => $pid,
                            'tstamp' => $now,
                            'crdate' => $now,
                            'sorting' => $iSort,
                            'sys_language_uid' => $langId,
                            'l10n_parent' => $origItemUid,
                            'l10n_source' => $origItemUid,
                            'uid_foreign' => $trCeUid,
                            'tablename' => 'tt_content',
                            'fieldname' => 'tx_asft_items',
                            'title' => $it['title'] ?? '',
                            'subtitle' => $it['subtitle'] ?? '',
                            'bodytext' => $it['bodytext'] ?? '',
                            'tags' => $it['tags'] ?? '',
                            'category' => $it['category'] ?? '',
                            'category_label' => $it['category_label'] ?? '',
                            'featured' => (int)($it['featured'] ?? 0),
                            'link_label' => $it['link_label'] ?? '',
                            'link' => $resolveLink((string)($it['link'] ?? '')),
                            'image' => $hasImg ? 1 : 0,
                        ]);
                        $trItemUid = (int)$itemConn->lastInsertId();
                        if ($hasImg && $trItemUid > 0) {
                            $this->attachFile($refConn, $pid, $fileMap[$it['image']], $trItemUid, 'tx_asft_item', 'image', 1, $now, $langId);
                        }
                    }
                    if ($createdItems !== []) {
                        $ceConn->update('tt_content', ['tx_asft_items' => count($createdItems)], ['uid' => $trCeUid]);
                    }
                }

                $sorting += 100;
            }
        }

        // 7. Put EXT:news detail plugin on Article Detail page (UID 10)
        $detailFlex = $this->newsFlexForm($pageUids['news_folder'], $pageUids['blog_detail'], $pageUids['blog']);
        $detailUid = $this->insertCe($ceConn, $pageUids['blog_detail'], [
            'CType' => 'news_newsdetail',
            'colPos' => 0,
            'sorting' => 100,
            'header' => '',
            'header_layout' => 100,
            'pi_flexform' => $detailFlex,
        ], $now);
        $this->localizeCe($ceConn, $detailUid, $pageUids['blog_detail'], 1, ['header_layout' => 100], $now);
        $this->localizeCe($ceConn, $detailUid, $pageUids['blog_detail'], 2, ['header_layout' => 100], $now);
        $ceCount++;

        // 8. Write Site Configuration (EN/DE/FR + Portfolio & News route enhancers)
        if (!$input->getOption('no-site') && $rootPageUid > 0) {
            $siteId = (string)$input->getOption('site-identifier');
            $siteBase = (string)$input->getOption('site-base');
            $contactUid = $pageUids['contact'] ?? $rootPageUid;
            $privacyUid = $pageUids['privacy'] ?? 9;
            $siteConfig = [
                'rootPageId' => $rootPageUid,
                'base' => $siteBase,
                'websiteTitle' => 'Alex Carter — Freelancer Portfolio',
                'dependencies' => ['as/as-freelancer-theme', 'georgringer/news', 'typo3/seo-sitemap', 'typo3/form'],
                'languages' => [
                    ['title' => 'English', 'enabled' => true, 'languageId' => 0, 'base' => '/', 'locale' => 'en_US.UTF-8', 'hreflang' => 'en-US', 'navigationTitle' => 'EN', 'flag' => 'us'],
                    ['title' => 'Deutsch', 'enabled' => true, 'languageId' => 1, 'base' => '/de/', 'locale' => 'de_DE.UTF-8', 'hreflang' => 'de-DE', 'navigationTitle' => 'DE', 'fallbackType' => 'fallback', 'fallbacks' => '0', 'flag' => 'de'],
                    ['title' => 'Français', 'enabled' => true, 'languageId' => 2, 'base' => '/fr/', 'locale' => 'fr_FR.UTF-8', 'hreflang' => 'fr-FR', 'navigationTitle' => 'FR', 'fallbackType' => 'fallback', 'fallbacks' => '0', 'flag' => 'fr'],
                ],
                'settings' => [
                    'freelancer' => [
                        'privacyPageUid' => $privacyUid,
                        'logoMode' => 'text',
                        'header' => ['ctaLink' => 't3://page?uid=' . $contactUid],
                        'profile' => ['ctaLink' => 't3://page?uid=' . $contactUid],
                        'footer' => ['ctaLink' => 't3://page?uid=' . $contactUid],
                        'theme' => ['accentColor' => '#6c3df4', 'fontPair' => 'fraunces-inter'],
                    ],
                ],
                'routeEnhancers' => [
                    'PortfolioProject' => [
                        'type' => 'Extbase',
                        'limitToPages' => [$pageUids['portfolio']],
                        'extension' => 'AsFreelancerTheme',
                        'plugin' => 'ProjectList',
                        'routes' => [[
                            'routePath' => '/{project_slug}',
                            '_controller' => 'Project::show',
                            '_arguments' => ['project_slug' => 'project'],
                        ]],
                        'defaultController' => 'Project::list',
                        'aspects' => [
                            'project_slug' => [
                                'type' => 'PersistedAliasMapper',
                                'tableName' => 'tx_asft_project',
                                'routeFieldName' => 'slug',
                            ],
                        ],
                    ],
                    'NewsBlog' => [
                        'type' => 'Extbase',
                        'limitToPages' => [$pageUids['blog_detail']],
                        'extension' => 'News',
                        'plugin' => 'Pi1',
                        'routes' => [[
                            'routePath' => '/{news_title}',
                            '_controller' => 'News::detail',
                            '_arguments' => ['news_title' => 'news'],
                        ]],
                        'defaultController' => 'News::list',
                        'aspects' => [
                            'news_title' => [
                                'type' => 'PersistedAliasMapper',
                                'tableName' => 'tx_news_domain_model_news',
                                'routeFieldName' => 'path_segment',
                            ],
                        ],
                    ],
                ],
            ];
            foreach (glob(\TYPO3\CMS\Core\Core\Environment::getConfigPath() . '/sites/autogenerated-' . $rootPageUid . '-*') ?: [] as $autoDir) {
                GeneralUtility::rmdir($autoDir, true);
            }
            $this->siteWriter->write($siteId, $siteConfig);
            $io->text(sprintf('Wrote site configuration "%s" (EN/DE/FR + Portfolio & News enhancers).', $siteId));
        }

        $io->success(sprintf('Seeded %d pages/folders, %d CEs, %d inline items, 6 projects, 3 news articles in EN/DE/FR.', count($pageUids), $ceCount, $itemCount));
        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $seo from DemoSeoCatalog
     * @param array<string, mixed> $extra doktype, backend_layout, nav_hide, ...
     * @return array<string, mixed>
     */
    private function pageRowFromSeo(array $seo, array $extra = []): array
    {
        $keys = [
            'title', 'slug', 'nav_title', 'seo_title', 'description',
            'og_title', 'og_description', 'twitter_title', 'twitter_description', 'twitter_card',
            'canonical_link', 'no_index', 'no_follow', 'sitemap_changefreq', 'sitemap_priority',
            'og_image', 'twitter_image',
        ];
        $row = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $seo)) {
                $row[$key] = $seo[$key];
            }
        }
        return array_merge($row, $extra);
    }

    private function createPage(int $pid, array $fields, int $sorting): int
    {
        $key = 'NEW_PG_' . $sorting;
        $dh = GeneralUtility::makeInstance(DataHandler::class);
        $dh->start(['pages' => [$key => array_merge([
            'pid' => $pid,
            'hidden' => 0,
            'backend_layout' => '',
            'backend_layout_next_level' => '',
        ], $fields)]], []);
        $dh->process_datamap();
        $uid = (int)($dh->substNEWwithIDs[$key] ?? 0);
        $this->connectionPool->getConnectionForTable('pages')->update('pages', ['sorting' => $sorting], ['uid' => $uid]);
        return $uid;
    }

    private function insertCe($conn, int $pid, array $fields, int $now): int
    {
        $conn->insert('tt_content', array_merge([
            'pid' => $pid,
            'tstamp' => $now,
            'crdate' => $now,
            'sys_language_uid' => 0,
            'colPos' => 0,
            'sorting' => 100,
        ], $fields));
        return (int)$conn->lastInsertId();
    }

    private function localizeCe($conn, int $origUid, int $pid, int $langId, array $overrides, int $now): int
    {
        $orig = $conn->select(['*'], 'tt_content', ['uid' => $origUid])->fetchAssociative();
        unset($orig['uid'], $orig['l10n_parent'], $orig['l18n_parent']);
        $conn->insert('tt_content', array_merge($orig, $overrides, [
            'pid' => $pid,
            'tstamp' => $now,
            'crdate' => $now,
            'sys_language_uid' => $langId,
            'l18n_parent' => $origUid,
            'l10n_source' => $origUid,
        ]));
        return (int)$conn->lastInsertId();
    }

    private function attachFile($refConn, int $pid, int $fileUid, int $foreignUid, string $table, string $field, int $sort, int $now, int $langId, array $extra = []): void
    {
        $refConn->insert('sys_file_reference', array_merge([
            'pid' => $pid,
            'tstamp' => $now,
            'crdate' => $now,
            'sys_language_uid' => $langId,
            'uid_local' => $fileUid,
            'uid_foreign' => $foreignUid,
            'tablenames' => $table,
            'fieldname' => $field,
            'sorting_foreign' => $sort,
        ], $extra));
    }

    private function seedAboutContainers($ceConn, int $pid, int $now): int
    {
        $count = 0;
        // 1. Section Container wrapping Story + 2-column Grid
        $secUid = $this->insertCe($ceConn, $pid, [
            'CType' => 'asft_section',
            'colPos' => 0,
            'sorting' => 100,
            'header' => 'About Alex Carter',
            'subheader' => 'Design & Engineering',
            'frame_class' => 'asft-surface',
            'tx_asft_children_1' => 1,
        ], $now);
        $count++;

        // 2-Column Grid inside Section
        $g2Uid = $this->insertCe($ceConn, $pid, [
            'CType' => 'asft_grid2',
            'colPos' => 201,
            'sorting' => 100,
            'header' => '',
            'header_layout' => 100,
            'tx_asft_container_parent' => $secUid,
            'tx_asft_container_column' => 1,
            'tx_asft_children_1' => 1,
            'tx_asft_children_2' => 1,
        ], $now);
        $count++;

        $this->insertCe($ceConn, $pid, [
            'CType' => 'text',
            'colPos' => 201,
            'sorting' => 100,
            'header' => 'Independent craft, zero agency overhead',
            'bodytext' => '<p>I partner directly with founders, product leaders and editorial teams to design and build fast, memorable TYPO3 websites. Every project starts with clear information architecture and ends with a clean, self-hosted codebase your team owns.</p>',
            'tx_asft_container_parent' => $g2Uid,
            'tx_asft_container_column' => 1,
        ], $now);
        $this->insertCe($ceConn, $pid, [
            'CType' => 'text',
            'colPos' => 202,
            'sorting' => 100,
            'header' => 'Built for editors and search engines alike',
            'bodytext' => '<p>Instead of brittle page builders, every section uses native TYPO3 content elements, structured records, and semantic HTML. Zero tracking cookies, zero external font requests, and Lighthouse scores above 95 out of the box.</p>',
            'tx_asft_container_parent' => $g2Uid,
            'tx_asft_container_column' => 2,
        ], $now);
        $count += 2;

        // 2. 3-Column Grid for Process (01 Discovery, 02 Design & Build, 03 Launch & Support)
        $g3Uid = $this->insertCe($ceConn, $pid, [
            'CType' => 'asft_grid3',
            'colPos' => 0,
            'sorting' => 200,
            'header' => 'How we work together',
            'subheader' => 'Process',
            'frame_class' => 'asft-tint',
            'tx_asft_children_1' => 1,
            'tx_asft_children_2' => 1,
            'tx_asft_children_3' => 1,
        ], $now);
        $count++;

        $steps = [
            [1, '01 · Discovery & Scope', '<p>We define goals, audience, sitemap and measurable KPIs in a focused 45-minute kickoff before writing a single line of code.</p>'],
            [2, '02 · Design & TYPO3 Build', '<p>Interactive Figma prototypes move straight into clean Fluid templates, accessible components and self-hosted motion.</p>'],
            [3, '03 · Launch & Handover', '<p>Performance tuning, Schema.org SEO verification, editor walkthrough videos and 30 days of post-launch support.</p>'],
        ];
        foreach ($steps as [$col, $h, $b]) {
            $this->insertCe($ceConn, $pid, [
                'CType' => 'text',
                'colPos' => 200 + $col,
                'sorting' => 100,
                'header' => $h,
                'bodytext' => $b,
                'tx_asft_container_parent' => $g3Uid,
                'tx_asft_container_column' => $col,
            ], $now);
            $count++;
        }

        // Localize About container elements for DE & FR
        $this->localizeCe($ceConn, $secUid, $pid, 1, ['header' => 'Über Alex Carter', 'subheader' => 'Design & Entwicklung'], $now);
        $this->localizeCe($ceConn, $secUid, $pid, 2, ['header' => 'À propos d’Alex Carter', 'subheader' => 'Design & Développement'], $now);
        $this->localizeCe($ceConn, $g3Uid, $pid, 1, ['header' => 'So arbeiten wir zusammen', 'subheader' => 'Prozess'], $now);
        $this->localizeCe($ceConn, $g3Uid, $pid, 2, ['header' => 'Notre méthode de travail', 'subheader' => 'Processus'], $now);

        return $count;
    }

    private function newsFlexForm(int $storagePid, int $detailPid, int $backPid): string
    {
        return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>'
            . '<T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
            . '<field index="settings.startingpoint"><value index="vDEF">' . $storagePid . '</value></field>'
            . '<field index="settings.recursive"><value index="vDEF">0</value></field>'
            . '</language></sheet><sheet index="additional"><language index="lDEF">'
            . '<field index="settings.detailPid"><value index="vDEF">' . $detailPid . '</value></field>'
            . '<field index="settings.backPid"><value index="vDEF">' . $backPid . '</value></field>'
            . '</language></sheet></data></T3FlexForms>';
    }

    private function translateCeFields(array $row, string $lang): array
    {
        $map = [
            'de' => [
                'Available for Q1 projects' => 'Verfügbar für Q1-Projekte',
                'I design & build' => 'Ich gestalte & baue',
                'View work' => 'Projekte ansehen',
                'Book a call' => 'Gespräch buchen',
                'Start a project' => 'Projekt starten',
                'Services' => 'Leistungen',
                'Selected work' => 'Ausgewählte Projekte',
                'Client love' => 'Kundenstimmen',
                'Simple, transparent pricing' => 'Klare, transparente Preise',
                'Frequently asked questions' => 'Häufig gestellte Fragen',
                'Ready to build something memorable?' => 'Bereit für ein starkes Projekt?',
                'Contact' => 'Kontakt',
                'Imprint' => 'Impressum',
                'Privacy Policy' => 'Datenschutzerklärung',
            ],
            'fr' => [
                'Available for Q1 projects' => 'Disponible pour vos projets Q1',
                'I design & build' => 'Je conçois & développe',
                'View work' => 'Voir les projets',
                'Book a call' => 'Réserver un appel',
                'Start a project' => 'Démarrer un projet',
                'Services' => 'Services',
                'Selected work' => 'Projets sélectionnés',
                'Client love' => 'Témoignages clients',
                'Simple, transparent pricing' => 'Tarifs clairs et transparents',
                'Frequently asked questions' => 'Questions fréquentes',
                'Ready to build something memorable?' => 'Prêt à lancer un projet mémorable ?',
                'Contact' => 'Contact',
                'Imprint' => 'Mentions légales',
                'Privacy Policy' => 'Politique de confidentialité',
            ],
        ];
        $tr = [];
        foreach (['header', 'subheader', 'tx_asft_badge', 'tx_asft_link_label', 'tx_asft_link2_label'] as $f) {
            $val = (string)($row[$f] ?? '');
            if ($val !== '' && isset($map[$lang][$val])) {
                $tr[$f] = $map[$lang][$val];
            }
        }
        return $tr;
    }

    /** @return list<array<string, mixed>> */
    private function getDemoProjects(): array
    {
        return [
            [
                'title' => 'Nordic Roast Coffee',
                'slug' => 'nordic-roast-coffee',
                'teaser' => 'Specialty coffee subscription storefront with editorial storytelling and sub-second page loads.',
                'description' => '<p>Nordic Roast needed a direct-to-consumer storefront that felt as warm and tactile as their Copenhagen tasting room. We redesigned the subscription selector, simplified checkout to two steps, and built the entire site on TYPO3 v14 with self-hosted typography.</p><h3>Key deliverables</h3><p>Brand refresh, interactive roast matcher, high-contrast mobile product cards, and automated email onboarding.</p>',
                'client' => 'Nordic Roast ApS',
                'year' => '2026',
                'services' => 'UI Design, TYPO3 v14, E-commerce',
                'category' => 'ecommerce',
                'link' => 'https://example.com/nordic-roast',
                'results' => "+64% | Subscription conversion
0.8s | Median mobile LCP
99/100 | Lighthouse accessibility",
                'featured' => true,
                'image' => 'proj1.jpg',
                'gallery' => ['proj2.jpg', 'proj3.jpg'],
                'de' => [
                    'title' => 'Nordic Roast Coffee',
                    'teaser' => 'Spezialitätenkaffee-Abo-Shop mit redaktionellem Storytelling und Ladezeiten unter einer Sekunde.',
                    'description' => '<p>Nordic Roast suchte einen Direct-to-Consumer-Shop, der so warm und handwerklich wirkt wie ihre Rösterei in Kopenhagen. Wir haben den Abo-Konfigurator vereinfacht und die gesamte Website auf TYPO3 v14 umgesetzt.</p>',
                    'results' => "+64% | Abo-Conversion
0,8s | Mobiler LCP
99/100 | Barrierefreiheit",
                ],
                'fr' => [
                    'title' => 'Nordic Roast Coffee',
                    'teaser' => 'Boutique d’abonnement café de spécialité avec storytelling éditorial et chargement ultra-rapide.',
                    'description' => '<p>Nordic Roast souhaitait une boutique directe aussi chaleureuse que son atelier de torréfaction à Copenhague. Nous avons simplifié le parcours d’abonnement et développé le site sous TYPO3 v14.</p>',
                    'results' => "+64% | Conversion abonnement
0,8s | LCP mobile médian
99/100 | Accessibilité Lighthouse",
                ],
            ],
            [
                'title' => 'Kova Architecture Studio',
                'slug' => 'kova-architecture-studio',
                'teaser' => 'Minimalist editorial portfolio showcasing residential timber architecture across Northern Europe.',
                'description' => '<p>Kova Architecture wanted their photography to breathe without heavy JavaScript sliders. We crafted an editorial grid with smooth Lenis scrolling, subtle GSAP reveals, and structured TYPO3 case study records their architects can update in minutes.</p>',
                'client' => 'Kova Architects',
                'year' => '2026',
                'services' => 'Art Direction, Fluid Templates, Motion',
                'category' => 'websites',
                'link' => 'https://example.com/kova',
                'results' => "3.2x | Time on case studies
+48% | Inbound inquiries
0 | Third-party cookies",
                'featured' => true,
                'image' => 'proj2.jpg',
                'gallery' => ['proj4.jpg', 'proj1.jpg'],
                'de' => [
                    'title' => 'Kova Architekturbüro',
                    'teaser' => 'Minimalistisches Editorial-Portfolio für zeitgenössische Holzarchitektur in Nordeuropa.',
                    'description' => '<p>Kova Architecture wollte großzügigen Raum für Architekturfotografie ohne überladene Slider. Entstanden ist ein ruhiges Editorial-Raster auf TYPO3 v14 mit strukturierten Projekt-Datensätzen.</p>',
                    'results' => "3,2x | Verweildauer
+48% | Projektanfragen
0 | Drittanbieter-Cookies",
                ],
                'fr' => [
                    'title' => 'Studio d’Architecture Kova',
                    'teaser' => 'Portfolio éditorial minimaliste mettant en valeur l’architecture bois en Europe du Nord.',
                    'description' => '<p>Kova Architecture souhaitait laisser respirer ses photographies sans scripts lourds. Nous avons conçu une grille éditoriale fluide sous TYPO3 v14 avec des fiches projet faciles à éditer.</p>',
                    'results' => "3,2x | Temps par étude de cas
+48% | Demandes entrantes
0 | Cookies tiers",
                ],
            ],
            [
                'title' => 'Veloce Mobility Identity',
                'slug' => 'veloce-mobility-identity',
                'teaser' => 'Complete visual identity, typography system and launch microsite for an urban e-bike brand.',
                'description' => '<p>From wordmark and color palette to interactive specs and dealer locator, Veloce launched across Germany and France with a cohesive identity system built for print, app and web.</p>',
                'client' => 'Veloce Mobility GmbH',
                'year' => '2025',
                'services' => 'Brand Identity, Design System, Web',
                'category' => 'branding',
                'link' => 'https://example.com/veloce',
                'results' => "12k | Launch waitlist signups
2 | European markets
100% | Self-hosted assets",
                'featured' => true,
                'image' => 'proj3.jpg',
                'gallery' => ['proj5.jpg', 'proj6.jpg'],
                'de' => [
                    'title' => 'Veloce Mobility Markenauftritt',
                    'teaser' => 'Ganzheitliche visuelle Identität, Typografie-System und Launch-Microsite für urbane E-Bikes.',
                    'description' => '<p>Von der Wortmarke über das Farbsystem bis zur zweisprachigen Launch-Website startete Veloce erfolgreich in Deutschland und Frankreich.</p>',
                    'results' => "12k | Wartelisten-Einträge
2 | Kernmärkte
100% | Lokal gehostete Assets",
                ],
                'fr' => [
                    'title' => 'Identité Veloce Mobility',
                    'teaser' => 'Identité visuelle complète, système typographique et site de lancement pour une marque de vélos électriques.',
                    'description' => '<p>Du logotype au microsite de lancement multilingue, Veloce a déployé une image cohérente en France et en Allemagne.</p>',
                    'results' => "12k | Inscrits liste d’attente
2 | Marchés européens
100% | Ressources auto-hébergées",
                ],
            ],
            [
                'title' => 'Lumen Analytics SaaS',
                'slug' => 'lumen-analytics-saas',
                'teaser' => 'High-converting B2B marketing site and documentation hub for a privacy-first analytics platform.',
                'description' => '<p>Lumen needed a marketing website that proved their privacy-first ethos: zero third-party trackers, instant page transitions, interactive pricing comparison and clear technical documentation.</p>',
                'client' => 'Lumen Metrics Inc.',
                'year' => '2025',
                'services' => 'Product Marketing, TYPO3, SEO',
                'category' => 'websites',
                'link' => 'https://example.com/lumen',
                'results' => "+52% | Demo bookings
98 | Mobile performance
+110% | Organic impressions",
                'featured' => false,
                'image' => 'proj4.jpg',
                'gallery' => ['proj2.jpg'],
                'de' => [
                    'title' => 'Lumen Analytics SaaS',
                    'teaser' => 'Konversionsstarke B2B-Marketing-Website für eine datenschutzfreundliche Analyse-Plattform.',
                    'description' => '<p>Lumen brauchte eine Website, die Datenschutz vorlebt: keine Tracker, blitzschnelle Ladezeiten und klare Preisvergleiche.</p>',
                    'results' => "+52% | Demo-Buchungen
98 | Mobile Performance
+110% | Organische Sichtbarkeit",
                ],
                'fr' => [
                    'title' => 'Lumen Analytics SaaS',
                    'teaser' => 'Site marketing B2B à forte conversion pour une plateforme analytique respectueuse de la vie privée.',
                    'description' => '<p>Lumen souhaitait un site vitrine à l’image de son engagement : zéro traceur externe, performance maximale et documentation claire.</p>',
                    'results' => "+52% | Démos réservées
98 | Performance mobile
+110% | Impressions organiques",
                ],
            ],
            [
                'title' => 'Solis Botanical Skincare',
                'slug' => 'solis-botanical-skincare',
                'teaser' => 'Refined e-commerce experience with ingredient transparency and editorial routines.',
                'description' => '<p>We paired calm editorial typography with fast-loading product cards and routine builders so customers can understand every botanical ingredient at a glance.</p>',
                'client' => 'Solis Labs',
                'year' => '2025',
                'services' => 'E-commerce UX, Photography Direction, Frontend',
                'category' => 'ecommerce',
                'link' => 'https://example.com/solis',
                'results' => "+39% | Average order value
-28% | Bounce rate
4.9★ | Customer satisfaction",
                'featured' => false,
                'image' => 'proj5.jpg',
                'gallery' => ['proj1.jpg'],
                'de' => [
                    'title' => 'Solis Botanical Skincare',
                    'teaser' => 'Hochwertiges E-Commerce-Erlebnis mit voller Inhaltsstoff-Transparenz und Pflegeroutinen.',
                    'description' => '<p>Ruhige Typografie trifft auf schnelle Produktkarten und transparente Inhaltsstoff-Übersichten.</p>',
                    'results' => "+39% | Warenkorbwert
-28% | Absprungrate
4,9★ | Kundenzufriedenheit",
                ],
                'fr' => [
                    'title' => 'Solis Botanical Skincare',
                    'teaser' => 'Expérience e-commerce raffinée mettant en avant la transparence des ingrédients naturels.',
                    'description' => '<p>Nous avons associé une typographie éditoriale apaisante à des fiches produits rapides et détaillées.</p>',
                    'results' => "+39% | Panier moyen
-28% | Taux de rebond
4,9★ | Satisfaction client",
                ],
            ],
            [
                'title' => 'Atelier Forma Editorial',
                'slug' => 'atelier-forma-editorial',
                'teaser' => 'Multilingual digital publication and exhibition archive for a Zurich design collective.',
                'description' => '<p>Built in English, German and French on TYPO3 v14, Atelier Forma combines an editorial essay archive with exhibition calendars and crisp typographic hierarchy.</p>',
                'client' => 'Atelier Forma Zürich',
                'year' => '2025',
                'services' => 'Multilingual TYPO3, Editorial Design, Accessibility',
                'category' => 'websites',
                'link' => 'https://example.com/atelier-forma',
                'results' => "3 | Languages (EN/DE/FR)
100 | Accessibility score
45% | Faster editing workflow",
                'featured' => false,
                'image' => 'proj6.jpg',
                'gallery' => ['proj3.jpg'],
                'de' => [
                    'title' => 'Atelier Forma Magazin',
                    'teaser' => 'Mehrsprachige digitale Publikation und Ausstellungsarchiv für ein Zürcher Designkollektiv.',
                    'description' => '<p>In Deutsch, Englisch und Französisch auf TYPO3 v14 umgesetzt — mit klarer typografischer Hierarchie und barrierefreier Navigation.</p>',
                    'results' => "3 | Sprachen (DE/EN/FR)
100 | Barrierefreiheit
45% | Schnellere Redaktion",
                ],
                'fr' => [
                    'title' => 'Atelier Forma Éditorial',
                    'teaser' => 'Publication numérique multilingue et archive d’expositions pour un collectif de design zurichois.',
                    'description' => '<p>Développé en français, allemand et anglais sous TYPO3 v14 avec une hiérarchie typographique rigoureuse.</p>',
                    'results' => "3 | Langues (FR/DE/EN)
100 | Score accessibilité
45% | Gain de temps éditorial",
                ],
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function getDemoNews(): array
    {
        return [
            [
                'title' => 'Designing Cookie-Free TYPO3 v14 Sites That Score 95+ on Mobile',
                'slug' => 'cookie-free-typo3-v14-performance',
                'category' => 'Performance',
                'image' => 'blog1.jpg',
                'teaser' => 'Self-hosting woff2 fonts, shipping lean CSS, and disabling unnecessary frontend scripts makes TYPO3 fast and GDPR-friendly by default.',
                'bodytext' => '<p>Modern European websites do not need cookie banners just to render custom fonts or smooth animations. By self-hosting variable or subsetted woff2 fonts directly inside your site package and avoiding third-party CDNs, you eliminate external DNS lookups and consent friction in one move.</p><h3>Three habits that move the needle</h3><p>First, bundle and minify CSS into a single stylesheet under 30 KB. Second, respect <code>prefers-reduced-motion</code> so GSAP and Lenis turn off cleanly for sensitive visitors. Third, size images with TYPO3 FAL processing instead of serving raw uploads.</p>',
                'de' => [
                    'title' => 'Cookie-freie TYPO3-v14-Websites mit 95+ Mobile-Score gestalten',
                    'teaser' => 'Lokal gehostete woff2-Schriften und schlankes CSS machen TYPO3 schnell und von Haus aus DSGVO-freundlich.',
                    'bodytext' => '<p>Moderne Websites brauchen keine Cookie-Banner, nur um schöne Schriften oder sanfte Animationen anzuzeigen. Durch lokales Hosting aller Schriften und Skripte entfallen externe Anfragen vollständig.</p>',
                ],
                'fr' => [
                    'title' => 'Concevoir des sites TYPO3 v14 sans cookies avec un score mobile de 95+',
                    'teaser' => 'L’auto-hébergement des polices woff2 et un CSS épuré rendent TYPO3 rapide et conforme au RGPD par défaut.',
                    'bodytext' => '<p>Les sites modernes n’ont pas besoin de bannières de cookies pour afficher une typographie soignée. Auto-héberger les polices et scripts supprime toute requête externe.</p>',
                ],
            ],
            [
                'title' => 'Why Structured TYPO3 Records Beat Freeform Page Builders',
                'slug' => 'structured-typo3-records-vs-page-builders',
                'category' => 'TYPO3',
                'image' => 'blog2.jpg',
                'teaser' => 'Separating portfolio projects and blog articles into dedicated tables keeps layouts consistent and multilingual editing effortless.',
                'bodytext' => '<p>When every case study is stored as a typed <code>tx_asft_project</code> record instead of a copy-pasted grid of boxes, redesigns take hours instead of weeks. Editors fill out clear fields—client, year, metrics, gallery, SEO—and TYPO3 handles speaking URLs, Schema.org JSON-LD and EN/DE/FR translations automatically.</p>',
                'de' => [
                    'title' => 'Warum strukturierte TYPO3-Datensätze freie Page-Builder schlagen',
                    'teaser' => 'Eigene Tabellen für Portfolio-Projekte und Blog-Artikel halten das Design konsistent und erleichtern Übersetzungen.',
                    'bodytext' => '<p>Wenn jede Fallstudie als strukturierter Datensatz gepflegt wird, bleiben Abstände, SEO-Metadaten und mehrsprachige URLs jederzeit konsistent.</p>',
                ],
                'fr' => [
                    'title' => 'Pourquoi les enregistrements TYPO3 structurés surpassent les constructeurs de pages',
                    'teaser' => 'Séparer les projets et les articles dans des tables dédiées garantit la cohérence graphique et simplifie le multilingue.',
                    'bodytext' => '<p>Avec des enregistrements structurés, les rédacteurs remplissent des champs clairs et TYPO3 gère automatiquement les URLs propres, le JSON-LD et les traductions.</p>',
                ],
            ],
            [
                'title' => 'Pairing Editorial Serifs with Crisp Geometric Sans on the Web',
                'slug' => 'editorial-serif-and-sans-font-pairings',
                'category' => 'Typography',
                'image' => 'blog3.jpg',
                'teaser' => 'How to choose display and body font pairings that stay legible in light and dark mode without bloating page weight.',
                'bodytext' => '<p>A strong freelancer portfolio needs personality without sacrificing readability. Pairing a warm optical serif like Fraunces or Playfair Display with a neutral sans-serif like Inter or Plus Jakarta Sans creates instant visual hierarchy—and switching between presets via CSS custom properties lets every freelancer make the theme their own.</p>',
                'de' => [
                    'title' => 'Redaktionelle Serifenschriften mit klaren Sans-Serifs kombinieren',
                    'teaser' => 'Wie Schriftpaare im Hell- und Dunkelmodus lesbar bleiben, ohne die Ladezeit zu belasten.',
                    'bodytext' => '<p>Ein starkes Freelancer-Portfolio verbindet Charakter mit Lesbarkeit. Über Site-Settings lassen sich alle drei lokal gehosteten Schriftpaare mit einem Klick umschalten.</p>',
                ],
                'fr' => [
                    'title' => 'Associer une serif éditoriale et une sans-serif géométrique sur le web',
                    'teaser' => 'Comment choisir des paires de polices lisibles en mode clair comme en mode sombre sans alourdir la page.',
                    'bodytext' => '<p>Un portfolio indépendant gagne en personnalité grâce au contraste typographique. Les trois paires auto-hébergées du thème se sélectionnent directement dans les réglages du site.</p>',
                ],
            ],
        ];
    }

    /** @return array<string, int> filename => sys_file.uid */
    private function importDemoImages(string $sourceDir): array
    {
        if (!is_dir($sourceDir)) {
            return [];
        }
        $storage = $this->storageRepository->getDefaultStorage();
        if ($storage === null) {
            return [];
        }
        $folder = $storage->hasFolder('as_freelancer_theme')
            ? $storage->getFolder('as_freelancer_theme')
            : $storage->createFolder('as_freelancer_theme');

        $map = [];
        foreach (glob($sourceDir . '*.{jpg,jpeg,png,webp,svg}', GLOB_BRACE) ?: [] as $src) {
            $name = basename($src);
            if ($storage->hasFileInFolder($name, $folder)) {
                $file = $storage->getFileInFolder($name, $folder);
            } else {
                $file = $storage->addFile($src, $folder, $name, DuplicationBehavior::REPLACE, false);
            }
            $map[$name] = $file->getUid();
        }
        return $map;
    }
}
