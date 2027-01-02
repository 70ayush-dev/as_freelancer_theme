<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Idempotent demo site wiring after impexp import or manual seed:
 * site configuration root + language-aware links, flexforms, route enhancers, registry.
 */
final class DemoSiteProvisioningService
{
    public const REGISTRY_PROVISIONED = 'as_freelancer_theme:demoProvisionedRootUid';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly SiteWriter $siteWriter,
        private readonly Registry $registry,
    ) {}

    /**
     * @param array<string, int> $pageUidsByKey logical keys from DemoPageCatalog (home, contact, …)
     */
    public function provision(array $pageUidsByKey, string $siteBase = '/'): void
    {
        $rootUid = $pageUidsByKey['home'] ?? 0;
        if ($rootUid <= 0) {
            return;
        }

        $exportToActual = [];
        foreach (DemoPageCatalog::exportPageUids() as $key => $exportUid) {
            if (isset($pageUidsByKey[$key])) {
                $exportToActual[$exportUid] = $pageUidsByKey[$key];
            }
        }

        $this->remapContentReferences($exportToActual, $rootUid);
        $this->writeSiteConfiguration($pageUidsByKey, $siteBase, $rootUid);
        $this->ensureSiteRoot($rootUid);
        $this->registry->set('extensionDataImport', self::REGISTRY_PROVISIONED, $rootUid);
    }

    public function provisionFromImportedTree(): bool
    {
        $rootUid = $this->findDemoRootPageUid();
        if ($rootUid <= 0) {
            return false;
        }
        $pageUidsByKey = $this->buildPageUidMap($rootUid);
        if ($pageUidsByKey === []) {
            return false;
        }
        $existing = (int)$this->registry->get('extensionDataImport', self::REGISTRY_PROVISIONED, 0);
        if ($existing === $rootUid) {
            $this->remapContentReferences($this->buildExportRemap($pageUidsByKey), $rootUid);
            $this->writeSiteConfiguration($pageUidsByKey, $this->resolveSiteBase(), $rootUid);
            return true;
        }
        $this->provision($pageUidsByKey, $this->resolveSiteBase());
        return true;
    }

    public function refreshErrorHandling(int $rootUid, int $errorPageUid = 0): void
    {
        $pageUidsByKey = $this->buildPageUidMap($rootUid);
        if ($errorPageUid > 0) {
            $pageUidsByKey['error'] = $errorPageUid;
        }
        $this->writeSiteConfiguration($pageUidsByKey, $this->resolveSiteBase(), $rootUid);
    }

    public function findDemoRootPageUid(): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')
            ->from('pages')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('sys_language_uid', 0),
                $qb->expr()->eq('is_siteroot', 1),
                $qb->expr()->eq('backend_layout', $qb->createNamedParameter('pagets__freelancer_home'))
            )
            ->orderBy('uid', 'DESC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    /**
     * @return array<string, int>
     */
    public function buildPageUidMap(int $rootUid): array
    {
        $slugToKey = [
            '/' => 'home',
            '/about' => 'about',
            '/services' => 'services',
            '/portfolio' => 'portfolio',
            '/pricing' => 'pricing',
            '/blog' => 'blog',
            '/contact' => 'contact',
            '/imprint' => 'imprint',
            '/privacy' => 'privacy',
            '/elements' => 'elements',
            '/elemente' => 'elements',
            '/blog/article' => 'blog_detail',
            '/projects-folder' => 'projects_folder',
            '/news-folder' => 'news_folder',
            DemoErrorPageService::SLUG => 'error',
        ];

        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'slug', 'pid', 'doktype')
            ->from('pages')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('sys_language_uid', 0)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $map = [];
        foreach ($rows as $row) {
            $slug = (string)$row['slug'];
            $key = $slugToKey[$slug] ?? null;
            if ($key === null) {
                continue;
            }
            if ($key === 'home' && (int)$row['uid'] !== $rootUid && (int)$row['pid'] !== 0) {
                continue;
            }
            $map[$key] = (int)$row['uid'];
        }
        if (!isset($map['home'])) {
            $map['home'] = $rootUid;
        }
        return $map;
    }

    /**
     * @param array<string, int> $pageUidsByKey
     * @return array<int, int>
     */
    private function buildExportRemap(array $pageUidsByKey): array
    {
        $exportToActual = [];
        foreach (DemoPageCatalog::exportPageUids() as $key => $exportUid) {
            if (isset($pageUidsByKey[$key])) {
                $exportToActual[$exportUid] = $pageUidsByKey[$key];
            }
        }
        return $exportToActual;
    }

    /**
     * @param array<int, int> $exportToActual
     */
    private function remapContentReferences(array $exportToActual, int $rootUid): void
    {
        if ($exportToActual === []) {
            return;
        }
        $ceConn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'pid', 'pages', 'pi_flexform', 'tx_asft_link', 'tx_asft_link2', 'CType')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->or(
                    $qb->expr()->like('pi_flexform', "'%startingpoint%'"),
                    $qb->expr()->like('pi_flexform', "'%detailPid%'"),
                    $qb->expr()->like('pi_flexform', "'%backPid%'"),
                    $qb->expr()->neq('pages', "''"),
                    $qb->expr()->like('tx_asft_link', "'t3://page?uid=%'"),
                    $qb->expr()->like('tx_asft_link2', "'t3://page?uid=%'")
                )
            )
            ->executeQuery()
            ->fetchAllAssociative();

        foreach ($rows as $row) {
            $updates = [];
            if (!empty($row['pages'])) {
                $updates['pages'] = $this->remapUidList((string)$row['pages'], $exportToActual);
            }
            if (!empty($row['pi_flexform'])) {
                $updates['pi_flexform'] = $this->remapFlexform((string)$row['pi_flexform'], $exportToActual);
            }
            foreach (['tx_asft_link', 'tx_asft_link2'] as $linkField) {
                if (!empty($row[$linkField])) {
                    $updates[$linkField] = $this->remapTypolink((string)$row[$linkField], $exportToActual);
                }
            }
            if ($updates !== []) {
                $ceConn->update('tt_content', $updates, ['uid' => (int)$row['uid']]);
            }
        }

        $itemConn = $this->connectionPool->getConnectionForTable('tx_asft_item');
        $iq = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $iq->getRestrictions()->removeAll();
        $items = $iq->select('uid', 'link')->from('tx_asft_item')
            ->where($iq->expr()->like('link', "'t3://page?uid=%'"))
            ->executeQuery()->fetchAllAssociative();
        foreach ($items as $item) {
            $newLink = $this->remapTypolink((string)$item['link'], $exportToActual);
            if ($newLink !== $item['link']) {
                $itemConn->update('tx_asft_item', ['link' => $newLink], ['uid' => (int)$item['uid']]);
            }
        }
    }

    /**
     * @param array<string, int> $pageUidsByKey
     */
    private function writeSiteConfiguration(array $pageUidsByKey, string $siteBase, int $rootUid): void
    {
        $contactUid = $pageUidsByKey['contact'] ?? $rootUid;
        $privacyUid = $pageUidsByKey['privacy'] ?? $contactUid;
        $portfolioUid = $pageUidsByKey['portfolio'] ?? $rootUid;
        $blogDetailUid = $pageUidsByKey['blog_detail'] ?? $rootUid;
        $newsFolderUid = $pageUidsByKey['news_folder'] ?? $rootUid;
        $projectsFolderUid = $pageUidsByKey['projects_folder'] ?? $rootUid;
        $errorUid = $pageUidsByKey['error'] ?? 0;

        foreach (glob(\TYPO3\CMS\Core\Core\Environment::getConfigPath() . '/sites/autogenerated-' . $rootUid . '-*') ?: [] as $autoDir) {
            GeneralUtility::rmdir($autoDir, true);
        }

        $this->siteWriter->write(DemoPageCatalog::SITE_IDENTIFIER, [
            'rootPageId' => $rootUid,
            'base' => $siteBase,
            'websiteTitle' => 'Alex Carter — Freelancer Portfolio',
            'dependencies' => ['as/as-freelancer-theme', 'georgringer/news', 'typo3/seo-sitemap', 'typo3/form'],
            'routes' => DemoSiteRoutes::forRootPage($rootUid),
            'languages' => [
                ['title' => 'English', 'enabled' => true, 'languageId' => 0, 'base' => '/', 'locale' => 'en_US.UTF-8', 'hreflang' => 'en-US', 'navigationTitle' => 'EN', 'flag' => 'us'],
                ['title' => 'Deutsch', 'enabled' => true, 'languageId' => 1, 'base' => '/de/', 'locale' => 'de_DE.UTF-8', 'hreflang' => 'de-DE', 'navigationTitle' => 'DE', 'fallbackType' => 'fallback', 'fallbacks' => '0', 'flag' => 'de'],
                ['title' => 'Français', 'enabled' => true, 'languageId' => 2, 'base' => '/fr/', 'locale' => 'fr_FR.UTF-8', 'hreflang' => 'fr-FR', 'navigationTitle' => 'FR', 'fallbackType' => 'fallback', 'fallbacks' => '0', 'flag' => 'fr'],
            ],
            'settings' => [
                'freelancer' => [
                    'name' => 'Alex Carter',
                    'email' => 'hello@example.com',
                    'privacyPageUid' => $privacyUid,
                    'imprintPageUid' => $pageUidsByKey['imprint'] ?? $privacyUid,
                    'portfolioPageUid' => $portfolioUid,
                    'logoMode' => 'text',
                    'header' => [
                        'ctaLabel' => 'Hire me',
                        'ctaLink' => 't3://page?uid=' . $contactUid,
                    ],
                    'profile' => ['ctaLink' => 't3://page?uid=' . $contactUid],
                    'footer' => [
                        'ctaLink' => 't3://page?uid=' . $contactUid,
                        'copyrightHolder' => 'Alex Carter',
                    ],
                    'theme' => [
                        'accentColor' => '#6c3df4',
                        'fontPair' => 'fraunces-inter',
                    ],
                    'sitemap' => [
                        'newsFolderPid' => $newsFolderUid,
                        'projectsFolderPid' => $projectsFolderUid,
                        'blogDetailPageUid' => $blogDetailUid,
                        'portfolioPageUid' => $portfolioUid,
                    ],
                ],
            ],
            'errorHandling' => $errorUid > 0 ? [
                [
                    'errorCode' => 404,
                    'errorHandler' => 'Page',
                    'errorContentSource' => (string)$errorUid,
                ],
            ] : [],
            'routeEnhancers' => [
                'PortfolioProject' => [
                    'type' => 'Extbase',
                    'limitToPages' => [$portfolioUid],
                    'extension' => 'AsFreelancerTheme',
                    'plugin' => 'ProjectList',
                    'routes' => [
                        ['routePath' => '/{project_slug}', '_controller' => 'Project::show', '_arguments' => ['project_slug' => 'project']],
                    ],
                    'defaultController' => 'Project::list',
                    'aspects' => [
                        'project_slug' => ['type' => 'PersistedAliasMapper', 'tableName' => 'tx_asft_project', 'routeFieldName' => 'slug'],
                    ],
                ],
                'NewsBlog' => [
                    'type' => 'Extbase',
                    'limitToPages' => [$blogDetailUid],
                    'extension' => 'News',
                    'plugin' => 'Pi1',
                    'routes' => [
                        ['routePath' => '/{news_title}', '_controller' => 'News::detail', '_arguments' => ['news_title' => 'news']],
                    ],
                    'defaultController' => 'News::list',
                    'aspects' => [
                        'news_title' => ['type' => 'PersistedAliasMapper', 'tableName' => 'tx_news_domain_model_news', 'routeFieldName' => 'path_segment'],
                    ],
                ],
            ],
        ]);
    }

    private function ensureSiteRoot(int $rootUid): void
    {
        $this->connectionPool->getConnectionForTable('pages')->update(
            'pages',
            ['is_siteroot' => 1, 'pid' => 0],
            ['uid' => $rootUid]
        );
    }

    private function resolveSiteBase(): string
    {
        $configFile = \TYPO3\CMS\Core\Core\Environment::getConfigPath()
            . '/sites/' . DemoPageCatalog::SITE_IDENTIFIER . '/config.yaml';
        if (is_file($configFile)) {
            $yaml = \Symfony\Component\Yaml\Yaml::parseFile($configFile);
            $base = (string)($yaml['base'] ?? '/');
            if ($base !== '') {
                return $base;
            }
        }
        if ($this->siteBaseConflictAtRoot()) {
            return '/as-freelancer/';
        }
        return '/';
    }

    private function siteBaseConflictAtRoot(): bool
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $count = (int)$qb->count('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('is_siteroot', 1),
            $qb->expr()->neq('backend_layout', $qb->createNamedParameter('pagets__freelancer_home'))
        )->executeQuery()->fetchOne();
        return $count > 0;
    }

    /**
     * @param array<int, int> $map
     */
    private function remapUidList(string $list, array $map): string
    {
        $uids = GeneralUtility::intExplode(',', $list, true);
        $out = [];
        foreach ($uids as $uid) {
            $out[] = $map[$uid] ?? $uid;
        }
        return implode(',', $out);
    }

    /**
     * @param array<int, int> $map
     */
    private function remapTypolink(string $link, array $map): string
    {
        if (preg_match('/^t3:\/\/page\?uid=(\d+)/', $link, $m)) {
            $old = (int)$m[1];
            if (isset($map[$old])) {
                return preg_replace('/uid=\d+/', 'uid=' . $map[$old], $link) ?? $link;
            }
        }
        return $link;
    }

    /**
     * @param array<int, int> $map
     */
    private function remapFlexform(string $xml, array $map): string
    {
        $out = $xml;
        foreach ($map as $old => $new) {
            $out = str_replace('>' . $old . '</value>', '>' . $new . '</value>', $out);
        }
        return $out;
    }
}