<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Reconnects tx_asft_item rows to their parent CE using Initialisation/demo-content.json
 * (page key, content element CType order, item title) — not a shared orphan pool sorted by page.
 */
final class DemoContentJsonInlineRelinkingService
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function relinkFromDemoContentJson(int $rootUid): void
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
        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');

        foreach ($spec['pages'] as $pageDef) {
            $pageKey = (string)($pageDef['key'] ?? '');
            if ($pageKey === '') {
                continue;
            }
            $slug = DemoPageCatalog::slugFor($pageKey, 0);
            $pageUid = $pageKey === 'home' ? $rootUid : ($pageLookup[0][$slug] ?? 0);
            if ($pageUid <= 0) {
                continue;
            }

            $ctypeCounters = [];
            foreach ((array)($pageDef['elements'] ?? []) as $elementDef) {
                $cType = (string)($elementDef['CType'] ?? '');
                if ($cType === '' || !is_array($elementDef['items'] ?? null)) {
                    continue;
                }
                $index = $ctypeCounters[$cType] ?? 0;
                $ctypeCounters[$cType] = $index + 1;

                $ceUid = $this->findContentElementOnPage($pageUid, $cType, $index);
                if ($ceUid <= 0) {
                    continue;
                }

                $linked = 0;
                foreach ($elementDef['items'] as $sortIdx => $itemDef) {
                    $title = trim((string)($itemDef['title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $itemUid = $this->findItemOnPageByTitle($pageUid, 0, $title);
                    if ($itemUid <= 0) {
                        continue;
                    }
                    $itemConn->update(
                        'tx_asft_item',
                        [
                            'uid_foreign' => $ceUid,
                            'tablename' => 'tt_content',
                            'fieldname' => 'tx_asft_items',
                            'sorting' => ($sortIdx + 1) * 10,
                        ],
                        ['uid' => $itemUid]
                    );
                    $linked++;
                }

                if ($linked > 0) {
                    $ceConn->update('tt_content', ['tx_asft_items' => $linked], ['uid' => $ceUid]);
                }
            }
        }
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
            $lang = (int)$row['sys_language_uid'];
            if ($uid !== $rootUid && (int)$row['pid'] !== $rootUid && !$this->isDescendant($rows, $uid, $rootUid)) {
                continue;
            }
            $lookup[$lang][(string)$row['slug']] = $uid;
        }
        return $lookup;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function isDescendant(array $rows, int $uid, int $rootUid): bool
    {
        $byUid = [];
        foreach ($rows as $row) {
            $byUid[(int)$row['uid']] = (int)$row['pid'];
        }
        $current = $uid;
        $guard = 0;
        while ($current > 0 && $guard < 64) {
            if ($current === $rootUid) {
                return true;
            }
            $current = $byUid[$current] ?? 0;
            $guard++;
        }
        return false;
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

    private function findItemOnPageByTitle(int $pageUid, int $languageId, string $title): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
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

        return (int)($row['uid'] ?? 0);
    }
}