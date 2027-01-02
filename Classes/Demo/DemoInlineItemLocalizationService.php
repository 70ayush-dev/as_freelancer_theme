<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Creates DE/FR tx_asft_item rows for translated content elements (reference parity).
 */
final class DemoInlineItemLocalizationService
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly DemoSiteProvisioningService $provisioningService,
    ) {}

    public function syncTranslatedInlineItems(int $rootUid): void
    {
        $pageUidMap = $this->collectDefaultLanguagePageUids($rootUid);
        $pageUids = array_keys($pageUidMap);
        if ($pageUids === []) {
            return;
        }

        $ceMap = $this->buildContentElementTranslationMap();
        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $now = time();

        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $enItems = $qb
            ->select('*')
            ->from('tx_asft_item')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('sys_language_uid', 0),
                $qb->expr()->eq('fieldname', $qb->createNamedParameter('tx_asft_items')),
                $qb->expr()->gt('uid_foreign', 0),
                $qb->expr()->in('pid', $pageUids)
            )
            ->orderBy('sorting', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        $countsByCe = [];

        foreach ($enItems as $enItem) {
            $enCeUid = (int)$enItem['uid_foreign'];
            $enItemUid = (int)$enItem['uid'];
            foreach ([1, 2] as $lang) {
                $trCeUid = $this->resolveTranslatedContentElementUid($enCeUid, $lang, $ceMap);
                if ($trCeUid <= 0) {
                    $trCeUid = $enCeUid;
                }

                $trUid = $this->findTranslatedItemUid($enItemUid, $lang, $trCeUid);
                $row = $this->buildTranslatedRow($enItem, $lang, $trCeUid, $now);
                if ($trUid > 0) {
                    $itemConn->update('tx_asft_item', $row, ['uid' => $trUid]);
                } else {
                    $itemConn->insert('tx_asft_item', $row);
                }
                $countsByCe[$trCeUid] = ($countsByCe[$trCeUid] ?? 0) + 1;
            }
        }

        foreach ($countsByCe as $ceUid => $count) {
            $ceConn->update('tt_content', ['tx_asft_items' => $count, 'tstamp' => $now], ['uid' => (int)$ceUid]);
        }
    }

    /**
     * @return array<int, true>
     */
    private function collectDefaultLanguagePageUids(int $rootUid): array
    {
        $uids = [$rootUid => true];
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'pid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', 0)
        )->executeQuery()->fetchAllAssociative();
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rows as $row) {
                $uid = (int)$row['uid'];
                if (isset($uids[$uid])) {
                    continue;
                }
                if (isset($uids[(int)$row['pid']])) {
                    $uids[$uid] = true;
                    $changed = true;
                }
            }
        }
        return $uids;
    }

    /**
     * @return array<int, array<int, int>>
     */
    private function buildContentElementTranslationMap(): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'sys_language_uid', 'l18n_parent')
            ->from('tt_content')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $map = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            $lang = (int)$row['sys_language_uid'];
            if ($lang === 0) {
                $map[$uid][0] = $uid;
                continue;
            }
            $parent = (int)$row['l18n_parent'];
            if ($parent > 0) {
                $map[$parent][$lang] = $uid;
            }
        }
        return $map;
    }

    /**
     * @param array<int, array<int, int>> $ceMap
     */
    private function resolveTranslatedContentElementUid(int $enCeUid, int $lang, array $ceMap): int
    {
        $mapped = $ceMap[$enCeUid][$lang] ?? 0;
        if ($mapped > 0) {
            return $mapped;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $byParent = (int)$qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', $lang),
            $qb->expr()->eq('l18n_parent', $enCeUid)
        )->setMaxResults(1)->executeQuery()->fetchOne();
        if ($byParent > 0) {
            return $byParent;
        }
        return $this->findTranslatedCeByPosition($enCeUid, $lang);
    }

    private function findTranslatedCeByPosition(int $enCeUid, int $lang): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $enRow = $qb->select('pid', 'sorting', 'CType', 'colPos')->from('tt_content')->where(
            $qb->expr()->eq('uid', $enCeUid)
        )->executeQuery()->fetchAssociative();
        if ($enRow === false) {
            return 0;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $uid = (int)$qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', $lang),
            $qb->expr()->eq('pid', (int)$enRow['pid']),
            $qb->expr()->eq('colPos', (int)$enRow['colPos']),
            $qb->expr()->eq('CType', $qb->createNamedParameter((string)$enRow['CType']))
        )->orderBy('sorting', 'ASC')->setMaxResults(1)->executeQuery()->fetchOne();
        return $uid;
    }

    private function findTranslatedItemUid(int $enItemUid, int $lang, int $trCeUid): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('tx_asft_item')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', $lang),
            $qb->expr()->eq('l10n_parent', $enItemUid),
            $qb->expr()->eq('uid_foreign', $trCeUid)
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    /**
     * @param array<string, mixed> $enItem
     * @return array<string, mixed>
     */
    private function buildTranslatedRow(array $enItem, int $lang, int $trCeUid, int $now): array
    {
        $enTitle = trim((string)($enItem['title'] ?? ''));
        $overrides = DemoInlineItemTranslationCatalog::overrides($lang, $enTitle);

        $row = [
            'pid' => (int)$enItem['pid'],
            'tstamp' => $now,
            'crdate' => $now,
            'deleted' => 0,
            'sys_language_uid' => $lang,
            'l10n_parent' => (int)$enItem['uid'],
            'l10n_source' => (int)$enItem['uid'],
            'uid_foreign' => $trCeUid,
            'tablename' => 'tt_content',
            'fieldname' => 'tx_asft_items',
            'sorting' => (int)($enItem['sorting'] ?? 0),
            'title' => $overrides['title'] ?? $enTitle,
            'subtitle' => $overrides['subtitle'] ?? (string)($enItem['subtitle'] ?? ''),
            'bodytext' => $overrides['bodytext'] ?? (string)($enItem['bodytext'] ?? ''),
            'tags' => $overrides['tags'] ?? (string)($enItem['tags'] ?? ''),
            'category' => (string)($enItem['category'] ?? ''),
            'category_label' => (string)($enItem['category_label'] ?? ''),
            'link' => (string)($enItem['link'] ?? ''),
            'link_label' => $overrides['link_label'] ?? (string)($enItem['link_label'] ?? ''),
            'featured' => (int)($enItem['featured'] ?? 0),
        ];
        return $row;
    }
}