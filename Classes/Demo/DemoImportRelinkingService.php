<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Registry;

/**
 * Restores translation and inline parent relations lost when Initialisation/data.xml
 * is imported via impexp (classic activation / extension:setup).
 */
final class DemoImportRelinkingService
{
    public const REGISTRY_RELINKED = 'as_freelancer_theme:demoImportRelinked';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly DemoSiteProvisioningService $provisioningService,
        private readonly Registry $registry,
        private readonly DemoContentJsonInlineRelinkingService $jsonInlineRelinkingService,
        private readonly DemoContentJsonCatalogAlignService $catalogAlignService,
        private readonly DemoInlineItemLocalizationService $inlineItemLocalizationService,
        private readonly DemoNewsReferenceAlignService $newsReferenceAlignService,
    ) {}

    public function completeAfterImport(): void
    {
        $rootUid = $this->provisioningService->findDemoRootPageUid();
        if ($rootUid <= 0) {
            return;
        }

        $this->relinkPages($rootUid);
        $this->localizePageTitles($rootUid);
        $this->relinkContentElements($rootUid);
        $this->fixTranslatedContentElementPids();
        $this->catalogAlignService->alignDemoPages($rootUid);
        $this->jsonInlineRelinkingService->relinkFromDemoContentJson($rootUid);
        $this->resolveAtPageLinksOnItems($rootUid);
        $this->resolveAtPageLinksOnContent($rootUid);
        $this->relinkInlineItems();
        $this->inlineItemLocalizationService->syncTranslatedInlineItems($rootUid);
        $this->resolveAtPageLinksOnItems($rootUid);
        $this->relinkInlineItems();
        $this->newsReferenceAlignService->align($rootUid);
        $this->relinkNestedGridContainerParents($rootUid);
        $this->relinkContainerChildrenByStructure($rootUid);
        $this->fixProcessStepContainerParents($rootUid);
        $this->fixAboutIntroCardsInGrid2($rootUid);
        $this->ensureSysfolderTranslations($rootUid);
        $this->jsonInlineRelinkingService->relinkFromDemoContentJson($rootUid);
        $this->deleteOrphanInlineItemsInDemoTree($rootUid);
        $this->alignLocalizedProjectSlugs($rootUid);
        $this->registry->set('extensionDataImport', self::REGISTRY_RELINKED, $rootUid);
    }

    public function alignLocalizedProjectSlugs(int $rootUid): void
    {
        $map = $this->provisioningService->buildPageUidMap($rootUid);
        $folderPid = (int)($map['projects_folder'] ?? 0);
        if ($folderPid <= 0) {
            return;
        }
        $conn = $this->connectionPool->getConnectionForTable('tx_asft_project');
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_project');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'title', 'slug', 'sys_language_uid', 'l10n_parent')
            ->from('tx_asft_project')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $folderPid)
            )
            ->executeQuery()
            ->fetchAllAssociative();
        /** @var array<int, string> $englishSlugsByUid */
        $englishSlugsByUid = [];
        /** @var array<string, int> $englishUidByTitle */
        $englishUidByTitle = [];
        foreach ($rows as $row) {
            if ((int)$row['sys_language_uid'] === 0) {
                $englishSlugsByUid[(int)$row['uid']] = (string)$row['slug'];
                $englishUidByTitle[(string)$row['title']] = (int)$row['uid'];
            }
        }
        $now = time();
        foreach ($rows as $row) {
            $languageId = (int)$row['sys_language_uid'];
            if ($languageId === 0) {
                continue;
            }
            $parentUid = (int)$row['l10n_parent'];
            if ($parentUid <= 0) {
                $parentUid = $englishUidByTitle[(string)$row['title']] ?? 0;
                if ($parentUid > 0) {
                    $conn->update(
                        'tx_asft_project',
                        ['l10n_parent' => $parentUid, 'l10n_source' => $parentUid, 'tstamp' => $now],
                        ['uid' => (int)$row['uid']]
                    );
                }
            }
            $englishSlug = $englishSlugsByUid[$parentUid] ?? '';
            if ($englishSlug === '') {
                continue;
            }
            $expectedSlug = DemoSeoCatalog::projectSlug($englishSlug, $languageId);
            if ($expectedSlug === (string)$row['slug']) {
                continue;
            }
            $conn->update(
                'tx_asft_project',
                ['slug' => $expectedSlug, 'tstamp' => $now],
                ['uid' => (int)$row['uid']]
            );
        }
    }

    private function deleteOrphanInlineItemsInDemoTree(int $rootUid): void
    {
        $pageUids = $this->collectDemoTreePageUids($rootUid);
        if ($pageUids === []) {
            return;
        }
        $conn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $orphans = $qb
            ->select('uid')
            ->from('tx_asft_item')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('uid_foreign', 0),
                $qb->expr()->in('pid', $pageUids)
            )
            ->executeQuery()
            ->fetchFirstColumn();
        $now = time();
        foreach ($orphans as $uid) {
            $conn->update('tx_asft_item', ['deleted' => 1, 'tstamp' => $now], ['uid' => (int)$uid]);
        }
    }

    /**
     * Nested asft_grid* elements inside sections carry colPos 201+ and must point at asft_section, not themselves.
     */
    private function relinkNestedGridContainerParents(int $rootUid): void
    {
        $pageUids = $this->collectDemoTreePageUids($rootUid);
        if ($pageUids === []) {
            return;
        }
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'pid', 'sys_language_uid', 'CType', 'colPos', 'sorting', 'tx_container_parent')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->in('pid', $pageUids)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $byPageLang = [];
        foreach ($rows as $row) {
            $byPageLang[(int)$row['pid']][(int)$row['sys_language_uid']][] = $row;
        }

        foreach ($rows as $row) {
            $cType = (string)$row['CType'];
            if (!str_starts_with($cType, 'asft_grid') || (int)$row['colPos'] < 200) {
                continue;
            }
            $parent = (int)$row['tx_container_parent'];
            if ($parent > 0 && $parent !== (int)$row['uid']) {
                continue;
            }
            $pid = (int)$row['pid'];
            $lang = (int)$row['sys_language_uid'];
            $sectionUid = $this->findSectionParentForNestedGrid($byPageLang[$pid][$lang] ?? [], (int)$row['sorting']);
            if ($sectionUid > 0) {
                $ceConn->update('tt_content', ['tx_container_parent' => $sectionUid], ['uid' => (int)$row['uid']]);
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $onPage
     */
    private function findSectionParentForNestedGrid(array $onPage, int $gridSorting): int
    {
        $sections = array_values(array_filter(
            $onPage,
            static fn(array $r): bool => (string)($r['CType'] ?? '') === 'asft_section' && (int)($r['colPos'] ?? 0) < 200
        ));
        usort($sections, static fn(array $a, array $b): int => (int)$a['sorting'] <=> (int)$b['sorting']);
        $pick = 0;
        foreach ($sections as $section) {
            if ((int)$section['sorting'] <= $gridSorting) {
                $pick = (int)$section['uid'];
            }
        }
        return $pick ?: (int)($sections[0]['uid'] ?? 0);
    }

    private function needsRelinking(int $rootUid): bool
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'slug', 'sys_language_uid', 'pid', 'is_siteroot', 'backend_layout')
            ->from('pages')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();
        $demoUids = array_keys($this->collectDemoPageUids($rootUid, $rows));
        if ($demoUids === []) {
            return false;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $brokenPages = (int)$qb->count('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->gt('sys_language_uid', 0),
            $qb->expr()->eq('l10n_parent', 0),
            $qb->expr()->in('uid', $demoUids)
        )->executeQuery()->fetchOne();
        if ($brokenPages > 0) {
            return true;
        }
        $ceQb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $brokenCe = (int)$ceQb->count('uid')->from('tt_content')->where(
            $ceQb->expr()->eq('deleted', 0),
            $ceQb->expr()->gt('sys_language_uid', 0),
            $ceQb->expr()->eq('l18n_parent', 0)
        )->executeQuery()->fetchOne();
        return $brokenCe > 0;
    }

    private function localizePageTitles(int $rootUid): void
    {
        $lookup = $this->buildPageSlugLookup($rootUid);
        $conn = $this->connectionPool->getConnectionForTable('pages');
        foreach (DemoPageCatalog::pageTranslations() as $key => $langs) {
            $enSlug = DemoPageCatalog::slugFor($key, 0);
            $enUid = $lookup[0][$enSlug] ?? ($key === 'home' ? $rootUid : 0);
            if ($enUid <= 0) {
                continue;
            }
            foreach ($langs as $langId => [$title, $slug]) {
                $trUid = $lookup[$langId][$slug] ?? 0;
                if ($trUid <= 0) {
                    continue;
                }
                $conn->update('pages', ['title' => $title], ['uid' => $trUid]);
            }
        }
    }

    private function relinkPages(int $rootUid): void
    {
        $conn = $this->connectionPool->getConnectionForTable('pages');
        $lookup = $this->buildPageSlugLookup($rootUid);

        foreach (DemoPageCatalog::PAGES as $key => $def) {
            $enSlug = DemoPageCatalog::slugFor($key, 0);
            $enUid = $lookup[0][$enSlug] ?? 0;
            if ($enUid <= 0 && $key === 'home') {
                $enUid = $rootUid;
            }
            if ($enUid <= 0) {
                continue;
            }

            foreach ([1, 2] as $langId) {
                $trSlug = DemoPageCatalog::slugFor($key, $langId);
                if ($trSlug === '') {
                    continue;
                }
                $trUid = $lookup[$langId][$trSlug] ?? 0;
                if ($trUid <= 0 || $trUid === $enUid) {
                    continue;
                }
                $conn->update(
                    'pages',
                    ['l10n_parent' => $enUid, 'l10n_source' => $enUid],
                    ['uid' => $trUid]
                );
            }
        }
    }

    /**
     * @return array<int, array<string, int>> languageId => slug => uid
     */
    private function buildPageSlugLookup(int $rootUid): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'slug', 'sys_language_uid', 'pid', 'is_siteroot', 'backend_layout')
            ->from('pages')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $demoUids = $this->collectDemoPageUids($rootUid, $rows);
        $lookup = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            if (!isset($demoUids[$uid])) {
                continue;
            }
            $langId = (int)$row['sys_language_uid'];
            $slug = (string)$row['slug'];
            $lookup[$langId][$slug] = $uid;
        }
        return $lookup;
    }

    /**
     * Demo tree pages + translated overlays (including pid=0 language copies).
     *
     * @param list<array<string, mixed>> $rows
     * @return array<int, true>
     */
    /**
     * @return list<int>
     */
    private function collectDemoTreePageUids(int $rootUid): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'pid', 'sys_language_uid', 'backend_layout', 'slug')
            ->from('pages')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();
        return array_map('intval', array_keys($this->collectDemoPageUids($rootUid, $rows)));
    }

    private function collectDemoPageUids(int $rootUid, array $rows): array
    {
        $byUid = [];
        foreach ($rows as $row) {
            $byUid[(int)$row['uid']] = $row;
        }

        $inTree = [$rootUid => true];
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rows as $row) {
                $uid = (int)$row['uid'];
                if (isset($inTree[$uid])) {
                    continue;
                }
                $pid = (int)$row['pid'];
                if (isset($inTree[$pid])) {
                    $inTree[$uid] = true;
                    $changed = true;
                }
            }
        }

        // Language overlays of the site root (pid=0, connected to root).
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            if (isset($inTree[$uid])) {
                continue;
            }
            if ((int)$row['pid'] !== 0) {
                continue;
            }
            if ((int)$row['sys_language_uid'] === 0) {
                continue;
            }
            $layout = (string)($row['backend_layout'] ?? '');
            if ($layout === 'pagets__freelancer_home' || ($row['slug'] ?? '') === '/') {
                $inTree[$uid] = true;
            }
        }

        return $inTree;
    }

    private function relinkContentElements(int $rootUid): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $pageRows = $qb
            ->select('uid', 'sys_language_uid', 'l10n_parent')
            ->from('pages')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $defaultPageByTranslation = [];
        $translatedPagesByDefault = [];
        foreach ($pageRows as $page) {
            $uid = (int)$page['uid'];
            $lang = (int)$page['sys_language_uid'];
            $parent = (int)$page['l10n_parent'];
            if ($lang === 0) {
                continue;
            }
            if ($parent > 0) {
                $defaultPageByTranslation[$uid] = $parent;
                $translatedPagesByDefault[$parent][$lang] = $uid;
            }
        }

        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $ceQb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $ces = $ceQb
            ->select('uid', 'pid', 'sys_language_uid', 'l18n_parent', 'colPos', 'CType', 'sorting', 'header')
            ->from('tt_content')
            ->where($ceQb->expr()->eq('deleted', 0))
            ->orderBy('pid')
            ->addOrderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        $defaultBuckets = [];
        foreach ($ces as $ce) {
            if ((int)$ce['sys_language_uid'] !== 0) {
                continue;
            }
            $bucketKey = $this->ceBucketKey((int)$ce['pid'], $ce);
            $defaultBuckets[$bucketKey][] = $ce;
        }
        foreach ($defaultBuckets as &$bucket) {
            usort($bucket, static fn(array $a, array $b): int => (int)$a['sorting'] <=> (int)$b['sorting']);
        }
        unset($bucket);

        $translationBuckets = [];
        foreach ($ces as $ce) {
            $lang = (int)$ce['sys_language_uid'];
            if ($lang === 0) {
                continue;
            }
            if ((int)$ce['l18n_parent'] > 0) {
                continue;
            }
            $pid = (int)$ce['pid'];
            $defaultPid = $defaultPageByTranslation[$pid] ?? $pid;
            $bucketKey = $this->ceBucketKey($defaultPid, $ce);
            $translationBuckets[$bucketKey][$lang][] = $ce;
        }
        foreach ($translationBuckets as &$langs) {
            foreach ($langs as &$bucket) {
                usort($bucket, static fn(array $a, array $b): int => (int)$a['sorting'] <=> (int)$b['sorting']);
            }
        }
        unset($langs, $bucket);

        foreach ($translationBuckets as $bucketKey => $langs) {
            $defaults = $defaultBuckets[$bucketKey] ?? [];
            if ($defaults === []) {
                continue;
            }
            foreach ($langs as $lang => $translated) {
                $count = min(count($defaults), count($translated));
                for ($i = 0; $i < $count; $i++) {
                    $defaultCe = $defaults[$i];
                    $trCe = $translated[$i];
                    $defaultPid = (int)$defaultCe['pid'];
                    $update = [
                        'l18n_parent' => (int)$defaultCe['uid'],
                        'l10n_source' => (int)$defaultCe['uid'],
                        'pid' => $defaultPid,
                    ];
                    $ceConn->update('tt_content', $update, ['uid' => (int)$trCe['uid']]);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $ce
     */
    private function ceBucketKey(int $pagePid, array $ce): string
    {
        return $pagePid . '|' . (int)$ce['colPos'] . '|' . (string)$ce['CType'];
    }

    /**
     * Connected-mode CEs must live on the default-language page uid (not the translated page overlay uid).
     */
    private function fixTranslatedContentElementPids(): void
    {
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('tt_content.uid', 'tt_content.pid', 'tt_content.sys_language_uid', 'tt_content.l18n_parent', 'p.l10n_parent AS page_default_uid')
            ->from('tt_content', 'tt_content')
            ->leftJoin(
                'tt_content',
                'pages',
                'p',
                $qb->expr()->and(
                    $qb->expr()->eq('p.uid', 'tt_content.pid'),
                    $qb->expr()->eq('p.deleted', 0)
                )
            )
            ->where(
                $qb->expr()->eq('tt_content.deleted', 0),
                $qb->expr()->gt('tt_content.sys_language_uid', 0),
                $qb->expr()->gt('tt_content.l18n_parent', 0)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        foreach ($rows as $row) {
            $pageDefault = (int)($row['page_default_uid'] ?? 0);
            if ($pageDefault > 0 && (int)$row['pid'] !== $pageDefault) {
                $ceConn->update('tt_content', ['pid' => $pageDefault], ['uid' => (int)$row['uid']]);
            }
        }
    }


    private function relinkContainerChildrenByStructure(int $rootUid): void
    {
        $pageUids = [];
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'pid')->from('pages')->where($qb->expr()->eq('deleted', 0))->executeQuery()->fetchAllAssociative();
        $pageUids[$rootUid] = true;
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rows as $row) {
                if (isset($pageUids[(int)$row['uid']])) {
                    continue;
                }
                if (isset($pageUids[(int)$row['pid']])) {
                    $pageUids[(int)$row['uid']] = true;
                    $changed = true;
                }
            }
        }

        $containerTypes = [
            'asft_section', 'asft_grid2', 'asft_grid3', 'asft_grid4', 'asft_grid5', 'asft_grid6',
            'asft_accordion', 'asft_tabs',
        ];
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $ceQb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $all = $ceQb
            ->select('uid', 'pid', 'sys_language_uid', 'l18n_parent', 'CType', 'colPos', 'sorting', 'header', 'tx_container_parent')
            ->from('tt_content')
            ->where($ceQb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $byUid = [];
        $translationOfDefault = [];
        foreach ($all as $row) {
            $uid = (int)$row['uid'];
            $byUid[$uid] = $row;
            $lang = (int)$row['sys_language_uid'];
            $l18n = (int)$row['l18n_parent'];
            if ($lang > 0 && $l18n > 0) {
                $translationOfDefault[$l18n][$lang] = $uid;
            }
        }

        $parentsByPageLang = [];
        foreach ($all as $row) {
            if (!isset($pageUids[(int)$row['pid']])) {
                continue;
            }
            if (!in_array((string)$row['CType'], $containerTypes, true)) {
                continue;
            }
            $pid = (int)$row['pid'];
            $lang = (int)$row['sys_language_uid'];
            $parentsByPageLang[$pid][$lang][] = $row;
        }
        foreach ($parentsByPageLang as &$byLang) {
            foreach ($byLang as &$list) {
                usort($list, static fn(array $a, array $b): int => (int)$a['sorting'] <=> (int)$b['sorting']);
            }
            unset($list);
        }
        unset($byLang);

        $resolveContainerUid = static function (int $candidateUid, int $childLang) use ($byUid, $translationOfDefault): int {
            if ($candidateUid <= 0) {
                return 0;
            }
            $parent = $byUid[$candidateUid] ?? null;
            if ($parent === null) {
                return 0;
            }
            $parentLang = (int)$parent['sys_language_uid'];
            if ($parentLang === $childLang) {
                return $candidateUid;
            }
            if ($childLang === 0 && $parentLang > 0) {
                return (int)($parent['l18n_parent'] ?: $candidateUid);
            }
            if ($childLang > 0 && $parentLang === 0) {
                return (int)($translationOfDefault[$candidateUid][$childLang] ?? 0);
            }
            if ($childLang > 0 && $parentLang > 0) {
                $defaultUid = (int)($parent['l18n_parent'] ?: 0);
                if ($defaultUid > 0) {
                    return (int)($translationOfDefault[$defaultUid][$childLang] ?? 0);
                }
            }
            return 0;
        };

        foreach ($all as $row) {
            if ((int)$row['colPos'] < 200) {
                continue;
            }
            $pid = (int)$row['pid'];
            $lang = (int)$row['sys_language_uid'];
            $parents = $parentsByPageLang[$pid][$lang] ?? $parentsByPageLang[$pid][0] ?? [];
            if ($parents === []) {
                continue;
            }
            $colPos = (int)$row['colPos'];
            $column = $colPos - 200;
            $parentUid = $resolveContainerUid((int)($row['tx_container_parent'] ?? 0), $lang);
            if ($parentUid === (int)$row['uid']) {
                $parentUid = 0;
            }
            if ($parentUid > 0 && !$this->containerSupportsColumn($byUid, $parentUid, $column)) {
                $parentUid = 0;
            }
            $header = (string)($row['header'] ?? '');
            if ($parentUid <= 0) {
                $parentUid = $this->matchContainerParentByColumn(
                    $parents,
                    $colPos,
                    (int)$row['sorting'],
                    (string)$row['CType'],
                    $header
                );
            }
            if ($parentUid <= 0) {
                continue;
            }
            if ((int)($row['tx_container_parent'] ?? 0) !== $parentUid) {
                $ceConn->update('tt_content', ['tx_container_parent' => $parentUid], ['uid' => (int)$row['uid']]);
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $parents
     */
    private function matchContainerParentByColumn(
        array $parents,
        int $colPos,
        int $childSorting,
        string $childCType = '',
        string $childHeader = '',
    ): int {
        if ($parents === [] || $colPos < 200) {
            return 0;
        }
        $column = $colPos - 200;
        $isProcessStep = (bool)preg_match('/^\d{2}\s*·/', $childHeader);
        $eligible = [];
        foreach ($parents as $p) {
            $parentCType = (string)($p['CType'] ?? '');
            $maxCol = $this->containerColumnCount($parentCType);
            if ($column < 1 || $column > $maxCol) {
                continue;
            }
            if ($isProcessStep && $parentCType !== 'asft_grid3') {
                continue;
            }
            if (!$isProcessStep && $parentCType === 'asft_grid3' && $childCType === 'text') {
                continue;
            }
            if (str_starts_with($childCType, 'asft_grid') && !in_array($parentCType, ['asft_section', 'asft_accordion', 'asft_tabs'], true)) {
                continue;
            }
            $eligible[] = $p;
        }
        if ($eligible === []) {
            foreach ($parents as $p) {
                $maxCol = $this->containerColumnCount((string)($p['CType'] ?? ''));
                if ($column >= 1 && $column <= $maxCol) {
                    $eligible[] = $p;
                }
            }
        }
        usort($eligible, static function (array $a, array $b) use ($childSorting): int {
            $aSort = (int)$a['sorting'];
            $bSort = (int)$b['sorting'];
            $aDist = abs($childSorting - $aSort);
            $bDist = abs($childSorting - $bSort);
            if ($aDist === $bDist) {
                return $aSort <=> $bSort;
            }
            return $aDist <=> $bDist;
        });
        return (int)($eligible[0]['uid'] ?? 0);
    }

    private function containerColumnCount(string $cType): int
    {
        return match ($cType) {
            'asft_grid2' => 2,
            'asft_grid3' => 3,
            'asft_grid4' => 4,
            'asft_grid5' => 5,
            'asft_grid6' => 6,
            'asft_accordion' => 1,
            'asft_tabs' => 2,
            default => 1,
        };
    }

    /**
     * @param array<int, array<string, mixed>> $byUid
     */
    private function containerSupportsColumn(array $byUid, int $parentUid, int $column): bool
    {
        if ($column < 1) {
            return false;
        }
        $parent = $byUid[$parentUid] ?? null;
        if ($parent === null) {
            return false;
        }
        return $column <= $this->containerColumnCount((string)($parent['CType'] ?? ''));
    }

    /**
     * About-page process steps share colPos slots with a 2-column grid; fix parent when stuck on grid2.
     */
    private function fixAboutIntroCardsInGrid2(int $rootUid): void
    {
        $lookup = $this->buildPageSlugLookup($rootUid);
        $aboutUid = $lookup[0]['/about'] ?? 0;
        if ($aboutUid <= 0) {
            return;
        }
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'CType', 'header', 'colPos', 'sorting', 'tx_container_parent')
            ->from('tt_content')
            ->where($qb->expr()->eq('deleted', 0), $qb->expr()->eq('pid', $aboutUid), $qb->expr()->eq('sys_language_uid', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $grid2Uid = 0;
        foreach ($rows as $row) {
            if ((string)$row['CType'] === 'asft_grid2') {
                $grid2Uid = (int)$row['uid'];
                break;
            }
        }
        if ($grid2Uid <= 0) {
            return;
        }

        $introHeaders = [
            'Independent craft, zero agency overhead' => [201, 100],
            'Built for editors and search engines alike' => [202, 200],
        ];
        foreach ($rows as $row) {
            if ((string)$row['CType'] !== 'text') {
                continue;
            }
            $header = (string)($row['header'] ?? '');
            if (!isset($introHeaders[$header])) {
                continue;
            }
            [$colPos, $sorting] = $introHeaders[$header];
            $ceConn->update(
                'tt_content',
                ['tx_container_parent' => $grid2Uid, 'colPos' => $colPos, 'sorting' => $sorting],
                ['uid' => (int)$row['uid']]
            );
        }
    }

    private function fixProcessStepContainerParents(int $rootUid): void
    {
        $lookup = $this->buildPageSlugLookup($rootUid);
        $aboutUid = $lookup[0]['/about'] ?? 0;
        if ($aboutUid <= 0) {
            return;
        }
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'pid', 'sys_language_uid', 'CType', 'header', 'colPos')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $aboutUid)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $grid3ByLang = [];
        foreach ($rows as $row) {
            if ((string)$row['CType'] !== 'asft_grid3') {
                continue;
            }
            $header = (string)($row['header'] ?? '');
            if (!preg_match('/work together|arbeiten wir|m[eé]thode/i', $header)) {
                continue;
            }
            $grid3ByLang[(int)$row['sys_language_uid']] = (int)$row['uid'];
        }
        if ($grid3ByLang === []) {
            return;
        }

        foreach ($rows as $row) {
            if ((string)$row['CType'] !== 'text') {
                continue;
            }
            $header = (string)($row['header'] ?? '');
            if (!preg_match('/^\d{2}\s*·/', $header)) {
                continue;
            }
            $lang = (int)$row['sys_language_uid'];
            $targetParent = $grid3ByLang[$lang] ?? $grid3ByLang[0] ?? 0;
            if ($targetParent <= 0) {
                continue;
            }
            $colPos = (int)$row['colPos'];
            $sorting = match ($colPos) {
                201 => 100,
                202 => 200,
                203 => 300,
                default => (int)$row['sorting'],
            };
            $ceConn->update(
                'tt_content',
                ['tx_container_parent' => $targetParent, 'sorting' => $sorting],
                ['uid' => (int)$row['uid']]
            );
        }
    }

    private function ensureSysfolderTranslations(int $rootUid): void
    {
        $lookup = $this->buildPageSlugLookup($rootUid);
        $conn = $this->connectionPool->getConnectionForTable('pages');
        $now = time();
        foreach (['news_folder', 'projects_folder'] as $key) {
            $enSlug = DemoPageCatalog::slugFor($key, 0);
            $enUid = $lookup[0][$enSlug] ?? 0;
            if ($enUid <= 0) {
                continue;
            }
            foreach (DemoPageCatalog::pageTranslations()[$key] ?? [] as $langId => [$title, $slug]) {
                if ($langId === 0) {
                    continue;
                }
                $trUid = $lookup[$langId][$slug] ?? 0;
                if ($trUid > 0) {
                    $conn->update('pages', ['title' => $title, 'l10n_parent' => $enUid, 'l10n_source' => $enUid], ['uid' => $trUid]);
                    continue;
                }
                $enRow = $this->connectionPool->getQueryBuilderForTable('pages')
                    ->select('pid')->from('pages')->where('uid = ' . $enUid)->executeQuery()->fetchAssociative();
                $conn->insert('pages', [
                    'pid' => (int)($enRow['pid'] ?? 0),
                    'tstamp' => $now,
                    'crdate' => $now,
                    'sys_language_uid' => $langId,
                    'l10n_parent' => $enUid,
                    'l10n_source' => $enUid,
                    'title' => $title,
                    'slug' => $slug,
                    'doktype' => 254,
                    'nav_hide' => 1,
                ]);
            }
        }
    }

    private function relinkInlineItems(): void
    {
        $conn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $items = $qb
            ->select('uid', 'uid_foreign', 'sys_language_uid', 'l10n_parent', 'sorting', 'title', 'fieldname')
            ->from('tx_asft_item')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $ceQb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $ceRows = $ceQb
            ->select('uid', 'sys_language_uid', 'l18n_parent')
            ->from('tt_content')
            ->where($ceQb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $translationOfCe = [];
        foreach ($ceRows as $ce) {
            $uid = (int)$ce['uid'];
            $lang = (int)$ce['sys_language_uid'];
            if ($lang === 0) {
                $translationOfCe[$uid][0] = $uid;
                continue;
            }
            $parent = (int)$ce['l18n_parent'];
            if ($parent > 0) {
                $translationOfCe[$parent][$lang] = $uid;
            }
        }

        $enItems = [];
        foreach ($items as $item) {
            if ((int)$item['sys_language_uid'] !== 0) {
                continue;
            }
            $foreign = (int)$item['uid_foreign'];
            $enItems[$foreign][] = $item;
        }

        foreach ($items as $item) {
            $lang = (int)$item['sys_language_uid'];
            if ($lang === 0) {
                continue;
            }

            $foreign = (int)$item['uid_foreign'];
            $enCeForForeign = null;
            foreach ($translationOfCe as $enCeUid => $byLang) {
                if (($byLang[$lang] ?? 0) === $foreign) {
                    $enCeForForeign = $enCeUid;
                    break;
                }
                if ($lang > 0 && ($byLang[0] ?? 0) === $foreign) {
                    $enCeForForeign = $foreign;
                    break;
                }
            }

            $enCeUid = $enCeForForeign ?? 0;
            if ($enCeUid <= 0) {
                foreach ($enItems as $candidateEnCe => $enItemList) {
                    foreach ($enItemList as $enItem) {
                        if ((int)$enItem['sorting'] === (int)$item['sorting']
                            && (string)$enItem['title'] === (string)$item['title']
                        ) {
                            $enCeUid = $candidateEnCe;
                            break 2;
                        }
                    }
                }
            }

            if ($enCeUid <= 0) {
                continue;
            }

            $enItemUid = 0;
            foreach ($enItems[$enCeUid] ?? [] as $enItem) {
                if ((int)$enItem['sorting'] === (int)$item['sorting']
                    && (string)$enItem['title'] === (string)$item['title']
                ) {
                    $enItemUid = (int)$enItem['uid'];
                    break;
                }
            }

            $targetCe = $translationOfCe[$enCeUid][$lang] ?? $foreign;
            $update = ['uid_foreign' => $targetCe];
            if ($enItemUid > 0) {
                $update['l10n_parent'] = $enItemUid;
                $update['l10n_source'] = $enItemUid;
            }
            $conn->update('tx_asft_item', $update, ['uid' => (int)$item['uid']]);
        }

        foreach ($items as $item) {
            if ((int)$item['sys_language_uid'] !== 0) {
                continue;
            }
            $foreign = (int)$item['uid_foreign'];
            if ($foreign <= 0) {
                continue;
            }
            $enCeUid = $translationOfCe[$foreign][0] ?? $foreign;
            if ($enCeUid !== $foreign) {
                $conn->update('tx_asft_item', ['uid_foreign' => $enCeUid], ['uid' => (int)$item['uid']]);
            }
        }
    }

    private function resolveAtPageLinksOnItems(int $rootUid): void
    {
        $pageUids = $this->provisioningService->buildPageUidMap($rootUid);
        if ($pageUids === []) {
            return;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'link')
            ->from('tx_asft_item')
            ->where($qb->expr()->eq('deleted', 0), $qb->expr()->like('link', "'@page:%'"))
            ->executeQuery()
            ->fetchAllAssociative();

        $conn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        foreach ($rows as $row) {
            $resolved = $this->resolveAtPageToken((string)$row['link'], $pageUids);
            if ($resolved !== '') {
                $conn->update('tx_asft_item', ['link' => $resolved], ['uid' => (int)$row['uid']]);
            }
        }
    }

    private function resolveAtPageLinksOnContent(int $rootUid): void
    {
        $pageUids = $this->provisioningService->buildPageUidMap($rootUid);
        if ($pageUids === []) {
            return;
        }
        $pageIds = $this->collectDemoTreePageUids($rootUid);
        if ($pageIds === []) {
            return;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'tx_asft_link', 'tx_asft_link2')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->in('pid', $pageIds),
                $qb->expr()->or(
                    $qb->expr()->like('tx_asft_link', "'@page:%'"),
                    $qb->expr()->like('tx_asft_link2', "'@page:%'")
                )
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        foreach ($rows as $row) {
            $update = [];
            foreach (['tx_asft_link', 'tx_asft_link2'] as $field) {
                $link = (string)($row[$field] ?? '');
                $resolved = $this->resolveAtPageToken($link, $pageUids);
                if ($resolved !== '') {
                    $update[$field] = $resolved;
                }
            }
            if ($update !== []) {
                $conn->update('tt_content', $update, ['uid' => (int)$row['uid']]);
            }
        }
    }

    /**
     * @param array<string, int> $pageUids
     */
    private function resolveAtPageToken(string $link, array $pageUids): string
    {
        if (!preg_match('/^@page:([a-z0-9_-]+)$/i', $link, $m)) {
            return '';
        }
        $key = str_replace('-', '_', $m[1]);
        $pageUid = (int)($pageUids[$key] ?? 0);
        if ($pageUid <= 0) {
            return '';
        }
        return 't3://page?uid=' . $pageUid;
    }
}