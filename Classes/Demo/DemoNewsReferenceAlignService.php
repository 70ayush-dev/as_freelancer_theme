<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * One blog section: EXT:news list with the three reference articles (removes TYPO3 typography demo posts + static asft_blog).
 */
final class DemoNewsReferenceAlignService
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly DemoSiteProvisioningService $provisioningService,
        private readonly StorageRepository $storageRepository,
    ) {}

    public function align(int $rootUid): void
    {
        $map = $this->provisioningService->buildPageUidMap($rootUid);
        $newsFolder = (int)($map['news_folder'] ?? 0);
        $blogPage = (int)($map['blog'] ?? 0);
        $blogDetail = (int)($map['blog_detail'] ?? 0);
        if ($newsFolder <= 0 || $blogPage <= 0) {
            return;
        }

        $this->removeStaticBlogContentElements($blogPage);
        $this->purgeLegacyNewsAndCategories($newsFolder);
        $fileMap = $this->importBlogImages();
        $this->insertReferenceNews($newsFolder, $fileMap);
        $this->ensureNewsListOnBlogPage($blogPage, $blogDetail, $newsFolder);
    }

    private function removeStaticBlogContentElements(int $blogPageUid): void
    {
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $uids = $qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $blogPageUid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('CType', $qb->createNamedParameter('asft_blog'))
        )->executeQuery()->fetchFirstColumn();
        $now = time();
        foreach ($uids as $uid) {
            $conn->update('tt_content', ['deleted' => 1, 'tstamp' => $now], ['uid' => (int)$uid]);
        }
    }

    private function purgeLegacyNewsAndCategories(int $newsFolderPid): void
    {
        $titles = DemoReferenceNewsCatalog::englishTitles();
        $newsConn = $this->connectionPool->getConnectionForTable('tx_news_domain_model_news');
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_news_domain_model_news');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'title')->from('tx_news_domain_model_news')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $newsFolderPid)
        )->executeQuery()->fetchAllAssociative();
        $now = time();
        foreach ($rows as $row) {
            if (in_array((string)$row['title'], $titles, true)) {
                continue;
            }
            $newsConn->update('tx_news_domain_model_news', ['deleted' => 1, 'tstamp' => $now], ['uid' => (int)$row['uid']]);
        }

        $catConn = $this->connectionPool->getConnectionForTable('sys_category');
        $catQb = $this->connectionPool->getQueryBuilderForTable('sys_category');
        $catQb->getRestrictions()->removeAll();
        $cats = $catQb->select('uid', 'title')->from('sys_category')->where(
            $catQb->expr()->eq('deleted', 0),
            $catQb->expr()->eq('pid', $newsFolderPid)
        )->executeQuery()->fetchAllAssociative();
        $keep = ['Design', 'Development', 'Performance'];
        foreach ($cats as $cat) {
            if (in_array((string)$cat['title'], $keep, true)) {
                continue;
            }
            $catConn->update('sys_category', ['deleted' => 1, 'tstamp' => $now], ['uid' => (int)$cat['uid']]);
        }
    }

    /**
     * @param array<string, int> $fileMap
     */
    private function insertReferenceNews(int $newsFolderPid, array $fileMap): void
    {
        $newsConn = $this->connectionPool->getConnectionForTable('tx_news_domain_model_news');
        $catConn = $this->connectionPool->getConnectionForTable('sys_category');
        $mmConn = $this->connectionPool->getConnectionForTable('sys_category_record_mm');
        $refConn = $this->connectionPool->getConnectionForTable('sys_file_reference');
        $now = time();

        foreach (DemoReferenceNewsCatalog::articles() as $ni => $article) {
            $enTitle = (string)$article['title'];
            $existingUid = $this->findNewsUid($newsFolderPid, $enTitle, 0);
            if ($existingUid > 0) {
                $this->updateNewsRow($newsConn, $existingUid, $article, 0, $now);
                $nUid = $existingUid;
            } else {
                $catUid = $this->ensureCategory($catConn, $newsFolderPid, (string)$article['category'], $now);
                $imgUid = $fileMap[(string)$article['image']] ?? 0;
                $newsConn->insert('tx_news_domain_model_news', [
                    'pid' => $newsFolderPid,
                    'tstamp' => $now,
                    'crdate' => $now,
                    'datetime' => $now - (($ni + 1) * 86400 * 7),
                    'sys_language_uid' => 0,
                    'title' => $enTitle,
                    'path_segment' => (string)$article['slug'],
                    'teaser' => (string)$article['teaser'],
                    'bodytext' => (string)$article['bodytext'],
                    'author' => 'Alex Carter',
                    'fal_media' => $imgUid > 0 ? 1 : 0,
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
                if ($imgUid > 0) {
                    $this->replaceNewsMedia($refConn, $newsFolderPid, $imgUid, $nUid, $now, 0);
                }
            }

            foreach ([1 => 'de', 2 => 'fr'] as $langId => $lk) {
                /** @var array{title: string, teaser: string, bodytext: string} $tr */
                $tr = $article[$lk];
                $trUid = $this->findNewsUid($newsFolderPid, $tr['title'], $langId);
                if ($trUid <= 0) {
                    $trUid = $this->findNewsByParent($newsFolderPid, $nUid, $langId);
                }
                $imgUid = $fileMap[(string)$article['image']] ?? 0;
                $fields = [
                    'tstamp' => $now,
                    'title' => $tr['title'],
                    'path_segment' => DemoSeoCatalog::newsSlug((string)$article['slug'], $langId),
                    'teaser' => $tr['teaser'],
                    'bodytext' => $tr['bodytext'],
                    'fal_media' => $imgUid > 0 ? 1 : 0,
                ];
                if ($trUid > 0) {
                    $newsConn->update('tx_news_domain_model_news', $fields, ['uid' => $trUid]);
                } else {
                    $newsConn->insert('tx_news_domain_model_news', array_merge($fields, [
                        'pid' => $newsFolderPid,
                        'crdate' => $now,
                        'datetime' => $now - (($ni + 1) * 86400 * 7),
                        'sys_language_uid' => $langId,
                        'l10n_parent' => $nUid,
                        'l10n_source' => $nUid,
                        'author' => 'Alex Carter',
                        'categories' => 1,
                    ]));
                    $trUid = (int)$newsConn->lastInsertId();
                }
                if ($imgUid > 0) {
                    $this->replaceNewsMedia($refConn, $newsFolderPid, $imgUid, $trUid, $now, $langId);
                }
            }
        }
    }

    private function ensureNewsListOnBlogPage(int $blogPageUid, int $detailPid, int $storagePid): void
    {
        $flex = $this->newsFlexForm($storagePid, $detailPid, $blogPageUid);
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $listUid = (int)$qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $blogPageUid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('CType', $qb->createNamedParameter('news_newsliststicky'))
        )->orderBy('sorting', 'ASC')->setMaxResults(1)->executeQuery()->fetchOne();

        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $now = time();
        $headers = [
            'header' => "Notes on design,\ncode & growth",
            'subheader' => 'Blog',
            'header_layout' => 1,
            'pi_flexform' => $flex,
            'colPos' => 0,
        ];
        if ($listUid > 0) {
            $conn->update('tt_content', array_merge($headers, ['tstamp' => $now, 'deleted' => 0, 'hidden' => 0]), ['uid' => $listUid]);
            return;
        }
        $conn->insert('tt_content', array_merge($headers, [
            'pid' => $blogPageUid,
            'tstamp' => $now,
            'crdate' => $now,
            'deleted' => 0,
            'hidden' => 0,
            'sys_language_uid' => 0,
            'CType' => 'news_newsliststicky',
            'sorting' => 100,
        ]));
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

    /** @param array<string, mixed> $article */
    private function updateNewsRow($newsConn, int $uid, array $article, int $lang, int $now): void
    {
        $newsConn->update('tx_news_domain_model_news', [
            'tstamp' => $now,
            'teaser' => (string)$article['teaser'],
            'bodytext' => (string)$article['bodytext'],
            'path_segment' => $lang === 0 ? (string)$article['slug'] : DemoSeoCatalog::newsSlug((string)$article['slug'], $lang),
        ], ['uid' => $uid]);
    }

    private function findNewsUid(int $pid, string $title, int $lang): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_news_domain_model_news');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('tx_news_domain_model_news')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pid),
            $qb->expr()->eq('sys_language_uid', $lang),
            $qb->expr()->eq('title', $qb->createNamedParameter($title))
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    private function findNewsByParent(int $pid, int $parentUid, int $lang): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_news_domain_model_news');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('tx_news_domain_model_news')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pid),
            $qb->expr()->eq('sys_language_uid', $lang),
            $qb->expr()->eq('l10n_parent', $parentUid)
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    private function ensureCategory($catConn, int $pid, string $title, int $now): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('sys_category');
        $qb->getRestrictions()->removeAll();
        $uid = (int)$qb->select('uid')->from('sys_category')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $pid),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('title', $qb->createNamedParameter($title))
        )->setMaxResults(1)->executeQuery()->fetchOne();
        if ($uid > 0) {
            return $uid;
        }
        $catConn->insert('sys_category', [
            'pid' => $pid,
            'tstamp' => $now,
            'crdate' => $now,
            'sys_language_uid' => 0,
            'title' => $title,
            'sorting' => 100,
        ]);
        return (int)$catConn->lastInsertId();
    }

    private function replaceNewsMedia($refConn, int $pid, int $fileUid, int $newsUid, int $now, int $lang): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $qb->getRestrictions()->removeAll();
        $refs = $qb->select('uid')->from('sys_file_reference')->where(
            $qb->expr()->eq('uid_foreign', $newsUid),
            $qb->expr()->eq('tablenames', $qb->createNamedParameter('tx_news_domain_model_news')),
            $qb->expr()->eq('fieldname', $qb->createNamedParameter('fal_media'))
        )->executeQuery()->fetchFirstColumn();
        foreach ($refs as $refUid) {
            $refConn->delete('sys_file_reference', ['uid' => (int)$refUid]);
        }
        $refConn->insert('sys_file_reference', [
            'pid' => $pid,
            'tstamp' => $now,
            'crdate' => $now,
            'uid_local' => $fileUid,
            'uid_foreign' => $newsUid,
            'tablenames' => 'tx_news_domain_model_news',
            'fieldname' => 'fal_media',
            'sorting_foreign' => 1,
            'sys_language_uid' => $lang,
        ]);
    }

    /** @return array<string, int> */
    private function importBlogImages(): array
    {
        $sourceDir = ExtensionManagementUtility::extPath('as_freelancer_theme', 'Initialisation/Files/Demo/');
        $need = ['blog1.jpg', 'blog2.jpg', 'blog3.jpg'];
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