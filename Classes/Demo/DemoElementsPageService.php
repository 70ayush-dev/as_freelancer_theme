<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Registry;

/**
 * Ensures the hidden /elements showcase page exists with accordion and tabs containers.
 */
final class DemoElementsPageService
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Registry $registry,
        private readonly DemoElementsShowcaseBuilder $showcaseBuilder,
        private readonly DemoSiteProvisioningService $provisioningService,
    ) {}

    public function ensureElementsPage(int $rootUid): void
    {
        $pageUid = $this->findElementsPageUid($rootUid);
        if ($pageUid <= 0) {
            $pageUid = $this->createElementsPage($rootUid);
        }
        if ($pageUid <= 0) {
            return;
        }
        $this->ensureTranslatedElementsPages($rootUid, $pageUid);

        $version = (int)$this->registry->get(
            'extensionDataImport',
            DemoElementsShowcaseBuilder::REGISTRY_KEY,
            0
        );
        if ($version < DemoElementsShowcaseBuilder::VERSION) {
            $pageMap = $this->provisioningService->buildPageUidMap($rootUid);
            $this->showcaseBuilder->rebuild($pageUid, $rootUid, $pageMap);
            $this->registry->set(
                'extensionDataImport',
                DemoElementsShowcaseBuilder::REGISTRY_KEY,
                DemoElementsShowcaseBuilder::VERSION
            );
            return;
        }

        $this->repairBrokenAccordionChildren($pageUid);
        $this->ensureTabsThirdColumn($pageUid);
    }

    /**
     * Replaces legacy accordion child text that shows a literal "+" in the body (impexp import).
     */
    private function repairBrokenAccordionChildren(int $pageUid): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $accordionUid = (int)$qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pageUid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('CType', $qb->createNamedParameter('asft_accordion'))
        )->setMaxResults(1)->executeQuery()->fetchOne();
        if ($accordionUid <= 0) {
            return;
        }
        $children = $qb
            ->select('uid', 'bodytext', 'header')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $pageUid),
                $qb->expr()->eq('tx_container_parent', $accordionUid)
            )
            ->executeQuery()
            ->fetchAllAssociative();
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $now = time();
        foreach ($children as $row) {
            $body = (string)($row['bodytext'] ?? '');
            if (str_contains($body, '<p><div class="faq-item">') || str_contains($body, '<p> <div class="faq-item">')) {
                $body = preg_replace('/<p>\s*(<div class="faq-item">)/', '$1', $body) ?? $body;
                $body = preg_replace('/(<\/div>\s*<\/div>\s*<\/div>)\s*<\/p>/', '$1', $body) ?? $body;
            }
            if (str_contains($body, 'class="q"') && !str_contains($body, '<p><button')) {
                $conn->update('tt_content', ['bodytext' => $body, 'tstamp' => $now], ['uid' => (int)$row['uid']]);
                continue;
            }
            if (str_contains($body, 'class="q"')) {
                continue;
            }
            $title = trim((string)($row['header'] ?? ''));
            if ($title === '') {
                $title = 'Accordion item';
            }
            $plain = trim(strip_tags($body));
            $text = $plain !== '' ? $plain : 'Content';
            $conn->update('tt_content', [
                'tstamp' => $now,
                'header' => '',
                'header_layout' => 100,
                'bodytext' => '<div class="faq-item"><button type="button" class="q" aria-expanded="false"><span>'
                    . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '</span><span class="faq-plus" aria-hidden="true">+</span></button><div class="a"><div class="rte"><p>'
                    . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '</p></div></div></div>',
            ], ['uid' => (int)$row['uid']]);
        }
    }

    private function findElementsPageUid(int $rootUid): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('pid', $rootUid),
            $qb->expr()->eq('slug', $qb->createNamedParameter('/elements'))
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    private function createElementsPage(int $rootUid): int
    {
        $now = time();
        $conn = $this->connectionPool->getConnectionForTable('pages');
        $conn->insert('pages', [
            'pid' => $rootUid,
            'tstamp' => $now,
            'crdate' => $now,
            'sys_language_uid' => 0,
            'doktype' => 1,
            'title' => 'Elements',
            'slug' => '/elements',
            'nav_hide' => 1,
            'backend_layout' => 'pagets__freelancer_default',
            'description' => 'Showcase of theme content elements and containers for editors.',
        ]);
        return (int)$conn->lastInsertId();
    }

    private function ensureTabsThirdColumn(int $pageUid): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $tabsUid = (int)$qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pageUid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('CType', $qb->createNamedParameter('asft_tabs'))
        )->setMaxResults(1)->executeQuery()->fetchOne();
        if ($tabsUid <= 0) {
            return;
        }
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $conn->update('tt_content', ['tx_asft_children_3' => 1, 'tstamp' => time()], ['uid' => $tabsUid]);
        $countQb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $countQb->getRestrictions()->removeAll();
        $hasThird = (int)$countQb->count('uid')->from('tt_content')->where(
            $countQb->expr()->eq('deleted', 0),
            $countQb->expr()->eq('pid', $pageUid),
            $countQb->expr()->eq('colPos', 203),
            $countQb->expr()->eq('tx_container_parent', $tabsUid)
        )->executeQuery()->fetchOne();
        if ($hasThird > 0) {
            return;
        }
        $now = time();
        $this->insertCe($conn, $pageUid, $now, 300, [
            'CType' => 'text',
            'colPos' => 203,
            'header' => 'Tab C',
            'bodytext' => '<p>Third tab column content.</p>',
            'tx_container_parent' => $tabsUid,
        ]);
    }

    private function ensureTranslatedElementsPages(int $rootUid, int $elementsUid): void
    {
        $conn = $this->connectionPool->getConnectionForTable('pages');
        foreach (DemoPageCatalog::pageTranslations()['elements'] ?? [] as $lang => [$title, $slug]) {
            $qb = $this->connectionPool->getQueryBuilderForTable('pages');
            $qb->getRestrictions()->removeAll();
            $existing = (int)$qb->count('uid')->from('pages')->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('sys_language_uid', $lang),
                $qb->expr()->eq('slug', $qb->createNamedParameter($slug))
            )->executeQuery()->fetchOne();
            if ($existing > 0) {
                continue;
            }
            $now = time();
            $conn->insert('pages', [
                'pid' => $rootUid,
                'tstamp' => $now,
                'crdate' => $now,
                'sys_language_uid' => $lang,
                'l10n_parent' => $elementsUid,
                'l10n_source' => $elementsUid,
                'title' => $title,
                'slug' => $slug,
                'doktype' => 1,
                'nav_hide' => 1,
                'backend_layout' => 'pagets__freelancer_default',
            ]);
        }
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function insertCe($conn, int $pid, int $now, int $sorting, array $fields): int
    {
        $row = array_merge([
            'pid' => $pid,
            'tstamp' => $now,
            'crdate' => $now,
            'sys_language_uid' => 0,
            'deleted' => 0,
            'sorting' => $sorting,
            'frame_class' => 'default',
            'header_layout' => 0,
        ], $fields);
        $conn->insert('tt_content', $row);
        return (int)$conn->lastInsertId();
    }
}