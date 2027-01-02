<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Hidden SYS page used as 404 error content source (renders inside site chrome).
 */
final class DemoErrorPageService
{
    public const SLUG = '/asft-system-404-content';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function ensureErrorPage(int $rootUid): int
    {
        $uid = $this->findErrorPageUid($rootUid);
        if ($uid > 0) {
            return $uid;
        }
        return $this->createErrorPage($rootUid);
    }

    private function findErrorPageUid(int $rootUid): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        return (int)$qb->select('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('pid', $rootUid),
            $qb->expr()->eq('slug', $qb->createNamedParameter(self::SLUG))
        )->setMaxResults(1)->executeQuery()->fetchOne();
    }

    private function createErrorPage(int $rootUid): int
    {
        $now = time();
        $pageConn = $this->connectionPool->getConnectionForTable('pages');
        $pageConn->insert('pages', [
            'pid' => $rootUid,
            'tstamp' => $now,
            'crdate' => $now,
            'deleted' => 0,
            'hidden' => 0,
            'nav_hide' => 1,
            'doktype' => 1,
            'title' => 'Page not found',
            'slug' => self::SLUG,
            'backend_layout' => 'pagets__freelancer_default',
            'sys_language_uid' => 0,
        ]);
        $pageUid = (int)$pageConn->lastInsertId();
        if ($pageUid <= 0) {
            return 0;
        }

        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $ceConn->insert('tt_content', [
            'pid' => $pageUid,
            'tstamp' => $now,
            'crdate' => $now,
            'deleted' => 0,
            'hidden' => 0,
            'CType' => 'text',
            'colPos' => 0,
            'header' => 'Page not found',
            'header_layout' => 2,
            'bodytext' => '<p>The page you requested does not exist or has moved.</p>',
            'sys_language_uid' => 0,
        ]);

        return $pageUid;
    }
}