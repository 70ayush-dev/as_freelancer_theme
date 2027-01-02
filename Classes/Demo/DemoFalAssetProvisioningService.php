<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Imports Initialisation/Files/Demo images into FAL and wires image references from demo-content.json.
 */
final class DemoFalAssetProvisioningService
{
    public function __construct(
        private readonly StorageRepository $storageRepository,
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function provisionDemoAssets(int $rootUid): void
    {
        $extPath = ExtensionManagementUtility::extPath('as_freelancer_theme');
        $fileMap = $this->importDemoImages($extPath . 'Initialisation/Files/Demo/');
        if ($fileMap === []) {
            return;
        }

        $path = $extPath . 'Initialisation/demo-content.json';
        if (!is_file($path)) {
            return;
        }
        /** @var array{pages?: list<array<string, mixed>>} $spec */
        $spec = json_decode((string)file_get_contents($path), true);
        $refConn = $this->connectionPool->getConnectionForTable('sys_file_reference');
        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $now = time();

        $pageLookup = $this->buildPageSlugLookup($rootUid);
        foreach ($spec['pages'] ?? [] as $pageDef) {
            $pageKey = (string)($pageDef['key'] ?? '');
            $slug = DemoPageCatalog::slugFor($pageKey, 0);
            $pageUid = $pageKey === 'home' ? $rootUid : ($pageLookup[0][$slug] ?? 0);
            if ($pageUid <= 0) {
                continue;
            }
            $ctypeCounters = [];
            foreach ((array)($pageDef['elements'] ?? []) as $elementDef) {
                $cType = (string)($elementDef['CType'] ?? '');
                if ($cType === '') {
                    continue;
                }
                $index = $ctypeCounters[$cType] ?? 0;
                $ctypeCounters[$cType] = $index + 1;

                foreach ((array)($elementDef['items'] ?? []) as $itemDef) {
                    $title = trim((string)($itemDef['title'] ?? ''));
                    $imageFile = (string)($itemDef['image'] ?? '');
                    if ($title === '' || $imageFile === '' || !isset($fileMap[$imageFile])) {
                        continue;
                    }
                    $itemUid = $this->findItemUid($pageUid, $title);
                    if ($itemUid <= 0) {
                        continue;
                    }
                    $itemConn->update('tx_asft_item', ['image' => 1], ['uid' => $itemUid]);
                    $this->attachFile($refConn, $pageUid, $fileMap[$imageFile], $itemUid, 'tx_asft_item', 'image', 1, $now);
                }
            }
        }

        $this->attachProjectRecordImages($fileMap, $rootUid, $refConn, $now);
    }

    /** @return array<string, int> */
    private function importDemoImages(string $sourceDir): array
    {
        if (!is_dir($sourceDir)) {
            return [];
        }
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
        foreach (glob($sourceDir . '*.{jpg,jpeg,png,webp,svg}', GLOB_BRACE) ?: [] as $src) {
            $name = basename($src);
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

    /**
     * @param array<string, int> $fileMap
     */
    private function attachProjectRecordImages(array $fileMap, int $rootUid, $refConn, int $now): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_project');
        $qb->getRestrictions()->removeAll();
        $projects = $qb
            ->select('uid', 'pid', 'title', 'slug')
            ->from('tx_asft_project')
            ->where($qb->expr()->eq('deleted', 0), $qb->expr()->eq('sys_language_uid', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $imageByTitle = [
            'Lumen Studio' => 'proj1.jpg',
            'Northwind Coffee' => 'proj2.jpg',
            'Atlas Legal' => 'proj3.jpg',
            'Bloom Cosmetics' => 'proj4.jpg',
            'FitTrack App' => 'proj5.jpg',
            'Maison Hotel' => 'proj6.jpg',
        ];

        $projConn = $this->connectionPool->getConnectionForTable('tx_asft_project');
        foreach ($projects as $project) {
            $title = (string)($project['title'] ?? '');
            $file = $imageByTitle[$title] ?? '';
            if ($file === '' || !isset($fileMap[$file])) {
                continue;
            }
            $uid = (int)$project['uid'];
            $pid = (int)$project['pid'];
            $projConn->update('tx_asft_project', ['main_image' => 1], ['uid' => $uid]);
            $this->attachFile($refConn, $pid, $fileMap[$file], $uid, 'tx_asft_project', 'main_image', 1, $now);
        }
    }

    private function findItemUid(int $pageUid, string $title): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('tx_asft_item')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pageUid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('title', $qb->createNamedParameter($title))
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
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

    private function attachFile($refConn, int $pid, int $fileUid, int $recordUid, string $table, string $field, int $sorting, int $now, int $lang = 0): void
    {
        $refConn->insert('sys_file_reference', [
            'pid' => $pid,
            'tstamp' => $now,
            'crdate' => $now,
            'uid_local' => $fileUid,
            'uid_foreign' => $recordUid,
            'tablenames' => $table,
            'fieldname' => $field,
            'sorting_foreign' => $sorting,
            'sys_language_uid' => $lang,
        ]);
    }
}