<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Aligns tt_content on demo pages with Initialisation/demo-content.json (headers, flags, inline source)
 * and removes legacy container stacks that no longer match the reference design.
 */
final class DemoContentJsonCatalogAlignService
{
    private const PROTECTED_CTYPES = [
        'form_formframework',
        'news_newsliststicky',
        'news_newsdetail',
        'news_newsselectedlist',
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function alignDemoPages(int $rootUid): void
    {
        $path = ExtensionManagementUtility::extPath('as_freelancer_theme', 'Initialisation/demo-content.json');
        if (!is_file($path)) {
            return;
        }
        /** @var array{pages?: list<array<string, mixed>>} $spec */
        $spec = json_decode((string)file_get_contents($path), true);
        if (!is_array($spec['pages'] ?? null)) {
            return;
        }

        $pageLookup = $this->buildPageSlugLookup($rootUid);
        foreach ($spec['pages'] as $pageDef) {
            $pageKey = (string)($pageDef['key'] ?? '');
            if ($pageKey === '' || $pageKey === 'elements') {
                continue;
            }
            $slug = DemoPageCatalog::slugFor($pageKey, 0);
            $pageUid = $pageKey === 'home' ? $rootUid : ($pageLookup[0][$slug] ?? 0);
            if ($pageUid <= 0) {
                continue;
            }

            $this->syncPageBackendLayout($pageUid, $pageDef);

            if ($pageKey === 'about') {
                $this->removeLegacyAboutContainers($pageUid);
            }

            $elements = (array)($pageDef['elements'] ?? []);
            if ($pageKey === 'blog') {
                $this->syncBlogNewsListHeaders($pageUid, $elements);
            }
            if ($pageKey === 'portfolio') {
                $this->removeVisiblePortfolioPlugins($pageUid);
            }

            $this->ensureReferenceElementsFromJson($pageUid, $pageDef, $pageKey);

            $matchedUids = $this->syncElementsOnPage($pageUid, $elements);
            $this->syncInlineItemsFromJson($pageUid, $elements);
            $this->softDeleteUnmatchedContent($pageUid, $matchedUids, $elements);
            $this->ensureReferenceElementsFromJson($pageUid, $pageDef, $pageKey);
            $this->syncElementsOnPage($pageUid, $elements);
            $this->syncInlineItemsFromJson($pageUid, $elements);
        }
    }

    /**
     * @param array<string, mixed> $pageDef
     */
    private function insertPortfolioProjectsFromJson(int $pageUid, array $pageDef): void
    {
        foreach ($pageDef['elements'] ?? [] as $elementDef) {
            if ((string)($elementDef['CType'] ?? '') !== 'asft_projects') {
                continue;
            }
            $now = time();
            $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
            $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
            $ceConn->insert('tt_content', [
                'pid' => $pageUid,
                'tstamp' => $now,
                'crdate' => $now,
                'deleted' => 0,
                'hidden' => 0,
                'sys_language_uid' => 0,
                'CType' => 'asft_projects',
                'colPos' => (int)($elementDef['colPos'] ?? 0),
                'sorting' => 100,
                'header' => (string)($elementDef['header'] ?? ''),
                'subheader' => (string)($elementDef['subheader'] ?? ''),
                'header_layout' => (int)($elementDef['header_layout'] ?? 0),
                'tx_asft_show_filters' => (int)($elementDef['tx_asft_show_filters'] ?? 0),
                'tx_asft_item_limit' => (int)($elementDef['tx_asft_item_limit'] ?? 0),
                'pages' => '',
            ]);
            $ceUid = (int)$ceConn->lastInsertId();
            $itemSort = 10;
            $count = 0;
            foreach ((array)($elementDef['items'] ?? []) as $itemDef) {
                $itemConn->insert('tx_asft_item', [
                    'pid' => $pageUid,
                    'tstamp' => $now,
                    'crdate' => $now,
                    'deleted' => 0,
                    'sys_language_uid' => 0,
                    'uid_foreign' => $ceUid,
                    'tablename' => 'tt_content',
                    'fieldname' => 'tx_asft_items',
                    'sorting' => $itemSort,
                    'title' => (string)($itemDef['title'] ?? ''),
                    'subtitle' => (string)($itemDef['subtitle'] ?? ''),
                    'category' => (string)($itemDef['category'] ?? ''),
                    'category_label' => (string)($itemDef['category_label'] ?? ''),
                    'link' => (string)($itemDef['link'] ?? ''),
                ]);
                $itemSort += 10;
                $count++;
            }
            if ($count > 0) {
                $ceConn->update('tt_content', ['tx_asft_items' => $count], ['uid' => $ceUid]);
            }
            break;
        }
    }

    /**
     * @param list<array<string, mixed>> $elements
     */
    /**
     * @param array<string, mixed> $pageDef
     */
    private function syncPageBackendLayout(int $pageUid, array $pageDef): void
    {
        $layout = (string)($pageDef['backend_layout'] ?? '');
        if ($layout === '') {
            return;
        }
        $this->connectionPool->getConnectionForTable('pages')->update(
            'pages',
            ['backend_layout' => $layout, 'tstamp' => time()],
            ['uid' => $pageUid]
        );
    }

    private function syncBlogNewsListHeaders(int $pageUid, array $elements): void
    {
        $blogDef = null;
        foreach ($elements as $elementDef) {
            if (in_array((string)($elementDef['CType'] ?? ''), ['asft_blog', 'news_newsliststicky'], true)) {
                $blogDef = $elementDef;
                break;
            }
        }
        if ($blogDef === null) {
            return;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $uid = (int)$qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pageUid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('CType', $qb->createNamedParameter('news_newsliststicky'))
        )->orderBy('sorting', 'ASC')->setMaxResults(1)->executeQuery()->fetchOne();
        if ($uid <= 0) {
            return;
        }
        $this->connectionPool->getConnectionForTable('tt_content')->update(
            'tt_content',
            [
                'header' => (string)($blogDef['header'] ?? ''),
                'subheader' => (string)($blogDef['subheader'] ?? ''),
                'header_layout' => (int)($blogDef['header_layout'] ?? 0),
            ],
            ['uid' => $uid]
        );
    }

    /**
     * @param list<array<string, mixed>> $elements
     * @return list<int>
     */
    private function syncElementsOnPage(int $pageUid, array $elements): array
    {
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $ctypeCounters = [];
        $matched = [];

        foreach ($elements as $elementDef) {
            $cType = (string)($elementDef['CType'] ?? '');
            if ($cType === '' || $cType === 'form_formframework') {
                continue;
            }
            $index = $ctypeCounters[$cType] ?? 0;
            $ctypeCounters[$cType] = $index + 1;

            $ceUid = $this->findContentElementOnPage($pageUid, $cType, $index);
            if ($ceUid <= 0) {
                continue;
            }
            $matched[] = $ceUid;

            $update = [
                'header' => (string)($elementDef['header'] ?? ''),
                'subheader' => (string)($elementDef['subheader'] ?? ''),
                'bodytext' => (string)($elementDef['bodytext'] ?? ''),
                'header_layout' => (int)($elementDef['header_layout'] ?? 0),
                'tx_asft_show_filters' => (int)($elementDef['tx_asft_show_filters'] ?? 0),
                'tx_asft_item_limit' => (int)($elementDef['tx_asft_item_limit'] ?? 0),
                'tx_asft_badge' => (string)($elementDef['tx_asft_badge'] ?? ''),
                'tx_asft_rotating_words' => (string)($elementDef['tx_asft_rotating_words'] ?? ''),
                'tx_asft_header_line2' => (string)($elementDef['tx_asft_header_line2'] ?? ''),
                'tx_asft_marquee' => (string)($elementDef['tx_asft_marquee'] ?? ''),
                'tx_asft_link_label' => (string)($elementDef['tx_asft_link_label'] ?? ''),
                'tx_asft_link' => (string)($elementDef['tx_asft_link'] ?? ''),
                'tx_asft_link2_label' => (string)($elementDef['tx_asft_link2_label'] ?? ''),
                'tx_asft_link2' => (string)($elementDef['tx_asft_link2'] ?? ''),
                'frame_class' => (string)($elementDef['frame_class'] ?? 'default'),
                'colPos' => (int)($elementDef['colPos'] ?? 0),
                'pages' => '',
            ];
            if ($cType === 'asft_projects') {
                $update['pages'] = '';
            }
            $ceConn->update('tt_content', $update, ['uid' => $ceUid]);
        }

        return $matched;
    }

    /**
     * Binds tx_asft_item rows to parent CE + fieldname tx_asft_items in demo-content.json order (not orphan pools).
     *
     * @param list<array<string, mixed>> $elements
     */
    private function syncInlineItemsFromJson(int $pageUid, array $elements): void
    {
        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $ctypeCounters = [];
        $now = time();

        foreach ($elements as $elementDef) {
            $cType = (string)($elementDef['CType'] ?? '');
            $itemDefs = $elementDef['items'] ?? null;
            if ($cType === '' || !is_array($itemDefs) || $itemDefs === []) {
                continue;
            }
            $index = $ctypeCounters[$cType] ?? 0;
            $ctypeCounters[$cType] = $index + 1;
            $ceUid = $this->findContentElementOnPage($pageUid, $cType, $index);
            if ($ceUid <= 0) {
                continue;
            }

            $kept = [];
            foreach ($itemDefs as $sortIdx => $itemDef) {
                if (!is_array($itemDef)) {
                    continue;
                }
                $sorting = ($sortIdx + 1) * 10;
                $itemUid = $this->resolveItemUidForParentField($pageUid, 0, $ceUid, 'tx_asft_items', $itemDef);
                $fields = $this->mapItemFields($itemDef);
                $fields['uid_foreign'] = $ceUid;
                $fields['tablename'] = 'tt_content';
                $fields['fieldname'] = 'tx_asft_items';
                $fields['sorting'] = $sorting;
                $fields['tstamp'] = $now;
                if ($itemUid > 0) {
                    $itemConn->update('tx_asft_item', $fields, ['uid' => $itemUid]);
                    $kept[] = $itemUid;
                } else {
                    $fields['pid'] = $pageUid;
                    $fields['crdate'] = $now;
                    $fields['deleted'] = 0;
                    $fields['sys_language_uid'] = 0;
                    $itemConn->insert('tx_asft_item', $fields);
                    $kept[] = (int)$itemConn->lastInsertId();
                }
            }

            if ($kept !== []) {
                $this->deleteSiblingItemsNotIn($ceUid, 'tx_asft_items', $kept);
                $ceConn->update('tt_content', ['tx_asft_items' => count($kept)], ['uid' => $ceUid]);
            }
        }

        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $orphans = $qb
            ->select('uid')
            ->from('tx_asft_item')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $pageUid),
                $qb->expr()->eq('sys_language_uid', 0),
                $qb->expr()->eq('uid_foreign', 0)
            )
            ->executeQuery()
            ->fetchFirstColumn();
        foreach ($orphans as $orphanUid) {
            $itemConn->update('tx_asft_item', ['deleted' => 1, 'tstamp' => $now], ['uid' => (int)$orphanUid]);
        }
    }

    /**
     * @param array<string, mixed> $itemDef
     * @return array<string, mixed>
     */
    private function mapItemFields(array $itemDef): array
    {
        return [
            'title' => (string)($itemDef['title'] ?? ''),
            'subtitle' => (string)($itemDef['subtitle'] ?? ''),
            'bodytext' => (string)($itemDef['bodytext'] ?? ''),
            'tags' => (string)($itemDef['tags'] ?? ''),
            'category' => (string)($itemDef['category'] ?? ''),
            'category_label' => (string)($itemDef['category_label'] ?? ''),
            'link' => (string)($itemDef['link'] ?? ''),
            'link_label' => (string)($itemDef['link_label'] ?? ''),
            'featured' => (int)($itemDef['featured'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $itemDef
     */
    private function resolveItemUidForParentField(
        int $pageUid,
        int $languageId,
        int $parentUid,
        string $fieldname,
        array $itemDef
    ): int {
        $title = trim((string)($itemDef['title'] ?? ''));
        $body = trim(strip_tags((string)($itemDef['bodytext'] ?? '')));
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();

        if ($title !== '') {
            $row = $qb
                ->select('uid')
                ->from('tx_asft_item')
                ->where(
                    $qb->expr()->eq('deleted', 0),
                    $qb->expr()->eq('pid', $pageUid),
                    $qb->expr()->eq('sys_language_uid', $languageId),
                    $qb->expr()->eq('uid_foreign', $parentUid),
                    $qb->expr()->eq('fieldname', $qb->createNamedParameter($fieldname)),
                    $qb->expr()->eq('title', $qb->createNamedParameter($title))
                )
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchAssociative();
            if ($row !== false) {
                return (int)$row['uid'];
            }
        }

        if ($title !== '') {
            $row = $qb
                ->select('uid')
                ->from('tx_asft_item')
                ->where(
                    $qb->expr()->eq('deleted', 0),
                    $qb->expr()->eq('pid', $pageUid),
                    $qb->expr()->eq('sys_language_uid', $languageId),
                    $qb->expr()->eq('title', $qb->createNamedParameter($title))
                )
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchAssociative();
            if ($row !== false) {
                return (int)$row['uid'];
            }
        }

        if ($body !== '') {
            $row = $qb
                ->select('uid')
                ->from('tx_asft_item')
                ->where(
                    $qb->expr()->eq('deleted', 0),
                    $qb->expr()->eq('pid', $pageUid),
                    $qb->expr()->eq('sys_language_uid', $languageId),
                    $qb->expr()->eq('bodytext', $qb->createNamedParameter($body))
                )
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchAssociative();
            if ($row !== false) {
                return (int)$row['uid'];
            }
        }

        return 0;
    }

    /**
     * @param list<int> $keepUids
     */
    private function deleteSiblingItemsNotIn(int $parentUid, string $fieldname, array $keepUids): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid')
            ->from('tx_asft_item')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('uid_foreign', $parentUid),
                $qb->expr()->eq('fieldname', $qb->createNamedParameter($fieldname))
            )
            ->executeQuery()
            ->fetchFirstColumn();
        $conn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        foreach ($rows as $uid) {
            if (!in_array((int)$uid, $keepUids, true)) {
                $conn->update('tx_asft_item', ['deleted' => 1, 'tstamp' => time()], ['uid' => (int)$uid]);
            }
        }
    }

    /**
     * @param list<int> $keepUids
     * @param list<array<string, mixed>> $jsonElements
     */
    private function softDeleteUnmatchedContent(int $pageUid, array $keepUids, array $jsonElements): void
    {
        $jsonCTypes = [];
        foreach ($jsonElements as $elementDef) {
            $jsonCTypes[] = (string)($elementDef['CType'] ?? '');
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'CType', 'subheader', 'frame_class')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $pageUid),
                $qb->expr()->eq('sys_language_uid', 0)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            if (in_array($uid, $keepUids, true)) {
                continue;
            }
            $cType = (string)$row['CType'];
            if (in_array($cType, self::PROTECTED_CTYPES, true)) {
                continue;
            }
            if ($cType !== '' && in_array($cType, $jsonCTypes, true)) {
                continue;
            }
            if ($cType === 'asfreelancertheme_projectlist' && str_contains((string)$row['subheader'], 'routing')) {
                continue;
            }
            if ((string)$row['frame_class'] === 'asft-routing-only') {
                continue;
            }
            $conn->update('tt_content', ['deleted' => 1], ['uid' => $uid]);
        }
    }

    private function removeLegacyAboutContainers(int $aboutUid): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'CType')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $aboutUid),
                $qb->expr()->eq('sys_language_uid', 0)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        foreach ($rows as $row) {
            $cType = (string)$row['CType'];
            if (!in_array($cType, ['asft_section', 'asft_grid2', 'asft_grid3', 'text', 'asft_hero'], true)) {
                continue;
            }
            $conn->update('tt_content', ['deleted' => 1], ['uid' => (int)$row['uid']]);
        }
    }

    /**
     * @param array<string, mixed> $pageDef
     */
    /**
     * @param array<string, mixed> $pageDef
     */
    private function ensureReferenceElementsFromJson(int $pageUid, array $pageDef, string $pageKey): void
    {
        if ($pageKey === 'about') {
            $this->insertElementsFromJson($pageUid, $pageDef, ['asft_services', 'asft_stats']);
        }
        if ($pageKey === 'services') {
            $this->insertElementsFromJson($pageUid, $pageDef, ['asft_services', 'asft_faq']);
        }
        if ($pageKey === 'pricing') {
            $this->insertElementsFromJson($pageUid, $pageDef, ['asft_pricing']);
        }
        if ($pageKey === 'portfolio' && !$this->pageHasCType($pageUid, 'asft_projects')) {
            $this->insertPortfolioProjectsFromJson($pageUid, $pageDef);
        }
    }

    /**
     * @param list<string> $allowedCTypes
     * @param array<string, mixed> $pageDef
     */
    private function insertElementsFromJson(int $pageUid, array $pageDef, array $allowedCTypes): void
    {
        $now = time();
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $sorting = 100;

        foreach ($pageDef['elements'] ?? [] as $elementDef) {
            $cType = (string)($elementDef['CType'] ?? '');
            if (!in_array($cType, $allowedCTypes, true) || $this->pageHasCType($pageUid, $cType)) {
                continue;
            }
            $ceConn->insert('tt_content', [
                'pid' => $pageUid,
                'tstamp' => $now,
                'crdate' => $now,
                'deleted' => 0,
                'hidden' => 0,
                'sys_language_uid' => 0,
                'CType' => $cType,
                'colPos' => (int)($elementDef['colPos'] ?? 0),
                'sorting' => $sorting,
                'header' => (string)($elementDef['header'] ?? ''),
                'subheader' => (string)($elementDef['subheader'] ?? ''),
                'bodytext' => (string)($elementDef['bodytext'] ?? ''),
                'header_layout' => (int)($elementDef['header_layout'] ?? 0),
                'tx_asft_show_filters' => (int)($elementDef['tx_asft_show_filters'] ?? 0),
                'tx_asft_item_limit' => (int)($elementDef['tx_asft_item_limit'] ?? 0),
            ]);
            $ceUid = (int)$ceConn->lastInsertId();
            $itemSort = 10;
            $count = 0;
            foreach ((array)($elementDef['items'] ?? []) as $itemDef) {
                if (!is_array($itemDef)) {
                    continue;
                }
                $fields = $this->mapItemFields($itemDef);
                $fields['pid'] = $pageUid;
                $fields['tstamp'] = $now;
                $fields['crdate'] = $now;
                $fields['deleted'] = 0;
                $fields['sys_language_uid'] = 0;
                $fields['uid_foreign'] = $ceUid;
                $fields['tablename'] = 'tt_content';
                $fields['fieldname'] = 'tx_asft_items';
                $fields['sorting'] = $itemSort;
                $itemConn->insert('tx_asft_item', $fields);
                $itemSort += 10;
                $count++;
            }
            if ($count > 0) {
                $ceConn->update('tt_content', ['tx_asft_items' => $count], ['uid' => $ceUid]);
            }
            $sorting += 100;
        }
    }

    private function removeVisiblePortfolioPlugins(int $pageUid): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'frame_class', 'subheader')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $pageUid),
                $qb->expr()->eq('sys_language_uid', 0),
                $qb->expr()->eq('CType', $qb->createNamedParameter('asfreelancertheme_projectlist'))
            )
            ->executeQuery()
            ->fetchAllAssociative();
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        foreach ($rows as $row) {
            if ((string)$row['frame_class'] === 'asft-routing-only') {
                continue;
            }
            $conn->update('tt_content', ['deleted' => 1], ['uid' => (int)$row['uid']]);
        }
    }

    private function pageHasCType(int $pageUid, string $cType): bool
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $count = (int)$qb->count('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pageUid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('CType', $qb->createNamedParameter($cType))
        )->executeQuery()->fetchOne();
        return $count > 0;
    }

    private function findContentElementOnPage(int $pageUid, string $cType, int $indexAmongType): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $pageUid),
                $qb->expr()->eq('sys_language_uid', 0),
                $qb->expr()->eq('CType', $qb->createNamedParameter($cType))
            )
            ->orderBy('sorting', 'ASC')
            ->executeQuery()
            ->fetchFirstColumn();

        return isset($rows[$indexAmongType]) ? (int)$rows[$indexAmongType] : 0;
    }

    /**
     * @return array<int, array<string, int>>
     */
    private function buildPageSlugLookup(int $rootUid): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'slug', 'sys_language_uid', 'pid')
            ->from('pages')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $lookup = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            $pid = (int)$row['pid'];
            if ($uid !== $rootUid && $pid !== $rootUid) {
                continue;
            }
            $lookup[(int)$row['sys_language_uid']][(string)$row['slug']] = $uid;
        }
        return $lookup;
    }
}