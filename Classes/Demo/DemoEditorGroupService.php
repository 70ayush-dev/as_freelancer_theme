<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Creates the default "AS Freelancer Editor" backend group with demo-tree access.
 */
final class DemoEditorGroupService
{
    public const GROUP_TITLE = 'AS Freelancer Editor';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function ensureEditorGroup(int $demoRootUid): void
    {
        $groupUid = $this->findGroupUid();
        if ($groupUid <= 0) {
            $groupUid = $this->createGroup($demoRootUid);
        } else {
            $this->updateGroup($groupUid, $demoRootUid);
        }
        if ($groupUid > 0) {
            $this->grantPagePermissions($groupUid, $demoRootUid);
        }
    }

    private function findGroupUid(): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('be_groups');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('be_groups')->where(
            $qb->expr()->eq('title', $qb->createNamedParameter(self::GROUP_TITLE))
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    private function createGroup(int $demoRootUid): int
    {
        $now = time();
        $conn = $this->connectionPool->getConnectionForTable('be_groups');
        $conn->insert('be_groups', $this->groupRow($demoRootUid, $now));
        return (int)$conn->lastInsertId();
    }

    private function updateGroup(int $groupUid, int $demoRootUid): void
    {
        $this->connectionPool->getConnectionForTable('be_groups')->update(
            'be_groups',
            $this->groupRow($demoRootUid, time()),
            ['uid' => $groupUid]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function groupRow(int $demoRootUid, int $now): array
    {
        $ctypes = [
            'text', 'textmedia', 'image', 'form_formframework', 'news_newsliststicky', 'news_newsdetail',
            'asft_hero', 'asft_services', 'asft_projects', 'asft_stats', 'asft_testimonials', 'asft_pricing',
            'asft_faq', 'asft_blog', 'asft_cta', 'asft_section', 'asft_grid2', 'asft_grid3', 'asft_grid4',
            'asft_grid5', 'asft_grid6', 'asft_accordion', 'asft_tabs', 'asfreelancertheme_projectlist',
        ];
        $allowedCtypes = implode(',', array_map(
            static fn(string $cType): string => 'tt_content:CType:' . $cType,
            $ctypes
        ));
        $tablesModify = 'pages,tt_content,tx_asft_item,tx_asft_project,sys_file_reference';

        return [
            'tstamp' => $now,
            'crdate' => $now,
            'title' => self::GROUP_TITLE,
            'description' => 'Can edit all theme demo content elements on the AS Freelancer demo tree.',
            'groupMods' => 'web_layout,records,content_status,web_FormFormbuilder,file_FilelistList,media_management',
            'db_mountpoints' => (string)$demoRootUid,
            'file_mountpoints' => '1:/form_definitions/,1:/user_upload/',
            'pagetypes_select' => '1,254,255',
            'tables_modify' => $tablesModify,
            'tables_select' => $tablesModify,
            'non_exclude_fields' => 'pages:__all,tt_content:__all,tx_asft_item:__all,tx_asft_project:__all',
            'explicit_allowdeny' => $allowedCtypes,
            'TSconfig' => "options.defaultUploadFolder = 1:/user_upload/\n",
        ];
    }

    private function grantPagePermissions(int $groupUid, int $demoRootUid): void
    {
        $pageUids = $this->collectSubtree($demoRootUid);
        $conn = $this->connectionPool->getConnectionForTable('pages');
        foreach ($pageUids as $pageUid) {
            $conn->update(
                'pages',
                ['perms_groupid' => $groupUid, 'perms_group' => 19],
                ['uid' => $pageUid]
            );
        }
    }

    /**
     * @return list<int>
     */
    private function collectSubtree(int $rootUid): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'pid')->from('pages')->where($qb->expr()->eq('deleted', 0))->executeQuery()->fetchAllAssociative();
        $uids = [$rootUid];
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rows as $row) {
                $uid = (int)$row['uid'];
                if (in_array($uid, $uids, true)) {
                    continue;
                }
                if (in_array((int)$row['pid'], $uids, true)) {
                    $uids[] = $uid;
                    $changed = true;
                }
            }
        }
        return $uids;
    }
}