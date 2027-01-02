<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Demo\DemoPageCatalog;
use AS\AsFreelancerTheme\Demo\DemoReferenceInventory;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\Schema\SchemaMigrator;
use TYPO3\CMS\Core\Database\Schema\SqlReader;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Package\PackageSetup;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Asserts demo import matches demo-content.json section/item inventory (reference design data parity).
 */
final class DemoReferenceInventoryTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'typo3/cms-fluid-styled-content',
        'typo3/cms-extbase',
        'typo3/cms-form',
        'typo3/cms-impexp',
        'typo3/cms-seo',
        'typo3/cms-backend',
    ];

    protected array $testExtensionsToLoad = [
        'container',
        'as_freelancer_theme',
        'news',
    ];

    private function bootstrapBackendUserAndSetup(): void
    {
        if (!($GLOBALS['BE_USER'] ?? null) instanceof CommandLineUserAuthentication) {
            Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        }
        $GLOBALS['BE_USER']->backendCheckLogin();
        $sqlReader = GeneralUtility::makeInstance(SqlReader::class);
        $statements = $sqlReader->getCreateTableStatementArray($sqlReader->getTablesDefinitionString());
        $migrator = GeneralUtility::makeInstance(SchemaMigrator::class);
        $updateStatements = $migrator->getUpdateSuggestions($statements);
        $updateStatements = array_merge_recursive(...array_values($updateStatements));
        $selectedStatements = [];
        foreach (['add', 'change', 'create_table', 'change_table'] as $action) {
            if (empty($updateStatements[$action])) {
                continue;
            }
            $selectedStatements = array_merge(
                $selectedStatements,
                array_combine(
                    array_keys($updateStatements[$action]),
                    array_fill(0, count($updateStatements[$action]), true)
                )
            );
        }
        if ($selectedStatements !== []) {
            $migrator->migrate($statements, $selectedStatements);
        } else {
            $migrator->install($statements);
        }
    }

    #[Test]
    public function extensionSetupMatchesReferenceInventoryPerSection(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $package = $this->get(PackageManager::class)->getPackage('as_freelancer_theme');
        $this->get(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);

        $rootUid = (int)$this->get(SiteFinder::class)->getSiteByIdentifier('as-freelancer')->getRootPageId();
        $itemQb = $this->getConnectionPool()->getQueryBuilderForTable('tx_asft_item');
        $itemQb->getRestrictions()->removeAll();
        $pageLookup = $this->pageSlugLookup($rootUid);
        $ceQb = $this->getConnectionPool()->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();

        $byLang = $this->pageSlugLookupByLang($rootUid);
        foreach ([0, 1, 2] as $languageId) {
            foreach (DemoReferenceInventory::inlineSections() as $section) {
                $pageKey = $section['pageKey'];
                $slugEn = DemoPageCatalog::slugFor($pageKey, 0);
                $defaultPageUid = $pageKey === 'home' ? $rootUid : ($byLang[0][$slugEn] ?? 0);
                $slug = DemoPageCatalog::slugFor($pageKey, $languageId);
                $translatedPageUid = $pageKey === 'home'
                    ? ($languageId === 0 ? $rootUid : $this->translatedHomeUid($rootUid, $languageId))
                    : ($byLang[$languageId][$slug] ?? 0);
                self::assertGreaterThan(0, $defaultPageUid, sprintf('Missing default page for %s', $pageKey));
                if ($languageId > 0) {
                    self::assertGreaterThan(0, $translatedPageUid, sprintf('Missing page for %s lang %d', $pageKey, $languageId));
                }

                $ceUid = $this->findContentElementUid(
                    $ceQb,
                    $defaultPageUid,
                    $translatedPageUid > 0 ? $translatedPageUid : $defaultPageUid,
                    $languageId,
                    $section['cType'],
                    $section['ordinal']
                );
                if ($ceUid <= 0 && $languageId > 0) {
                    $ceUid = $this->findContentElementUid(
                        $ceQb,
                        $defaultPageUid,
                        $defaultPageUid,
                        0,
                        $section['cType'],
                        $section['ordinal']
                    );
                }
                self::assertGreaterThan(
                    0,
                    $ceUid,
                    sprintf('%s %s[%d] CE missing lang %d', $pageKey, $section['cType'], $section['ordinal'], $languageId)
                );

                $rows = $itemQb
                    ->select('title', 'sorting')
                    ->from('tx_asft_item')
                    ->where(
                        $itemQb->expr()->eq('deleted', 0),
                        $itemQb->expr()->eq('uid_foreign', $ceUid),
                        $itemQb->expr()->eq('sys_language_uid', $languageId),
                        $itemQb->expr()->eq('fieldname', $itemQb->createNamedParameter('tx_asft_items'))
                    )
                    ->orderBy('sorting', 'ASC')
                    ->executeQuery()
                    ->fetchAllAssociative();

                self::assertCount(
                    $section['itemCount'],
                    $rows,
                    sprintf('%s %s[%d] item count lang %d', $pageKey, $section['cType'], $section['ordinal'], $languageId)
                );
                if ($languageId === 0 && $section['firstTitle'] !== '') {
                    self::assertSame($section['firstTitle'], (string)($rows[0]['title'] ?? ''));
                }
                if ($languageId === 0 && $section['lastTitle'] !== '' && $section['itemCount'] > 0) {
                    self::assertSame($section['lastTitle'], (string)($rows[$section['itemCount'] - 1]['title'] ?? ''));
                }
            }
        }

        $orphans = (int)$itemQb->count('uid')->from('tx_asft_item')->where(
            $itemQb->expr()->eq('deleted', 0),
            $itemQb->expr()->eq('uid_foreign', 0)
        )->executeQuery()->fetchOne();
        self::assertSame(0, $orphans);
    }

    /**
     * @return array<string, int>
     */
    /**
     * @return array<string, int>
     */
    private function pageSlugLookup(int $rootUid): array
    {
        return $this->pageSlugLookupByLang($rootUid)[0] ?? [];
    }

    /**
     * @return array<int, array<string, int>>
     */
    private function pageSlugLookupByLang(int $rootUid): array
    {
        $qb = $this->getConnectionPool()->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'slug', 'pid', 'sys_language_uid', 'l10n_parent')->from('pages')->where(
            $qb->expr()->eq('deleted', 0)
        )->executeQuery()->fetchAllAssociative();
        $lookup = [];
        foreach ($rows as $row) {
            $lang = (int)$row['sys_language_uid'];
            $uid = (int)$row['uid'];
            $pid = (int)$row['pid'];
            $inTree = $uid === $rootUid || $pid === $rootUid;
            if ($lang > 0 && (int)$row['l10n_parent'] === $rootUid && $pid === 0) {
                $inTree = true;
            }
            if (!$inTree && $lang > 0) {
                $parent = (int)$row['l10n_parent'];
                if ($parent > 0) {
                    $inTree = true;
                }
            }
            if (!$inTree) {
                continue;
            }
            $lookup[$lang][(string)$row['slug']] = $uid;
        }
        return $lookup;
    }

    private function findContentElementUid(
        $ceQb,
        int $defaultPageUid,
        int $translatedPageUid,
        int $languageId,
        string $cType,
        int $ordinal
    ): int {
        foreach (array_unique([$translatedPageUid, $defaultPageUid]) as $pid) {
            if ($pid <= 0) {
                continue;
            }
            $ceRows = $ceQb
                ->select('uid')
                ->from('tt_content')
                ->where(
                    $ceQb->expr()->eq('deleted', 0),
                    $ceQb->expr()->eq('pid', $pid),
                    $ceQb->expr()->eq('sys_language_uid', $languageId),
                    $ceQb->expr()->eq('CType', $ceQb->createNamedParameter($cType))
                )
                ->orderBy('sorting', 'ASC')
                ->executeQuery()
                ->fetchFirstColumn();
            $ceUid = (int)($ceRows[$ordinal] ?? 0);
            if ($ceUid > 0) {
                return $ceUid;
            }
        }
        return 0;
    }

    private function translatedHomeUid(int $rootUid, int $languageId): int
    {
        $qb = $this->getConnectionPool()->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $uid = (int)$qb->select('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', $languageId),
            $qb->expr()->eq('l10n_parent', $rootUid)
        )->setMaxResults(1)->executeQuery()->fetchOne();
        return $uid > 0 ? $uid : $rootUid;
    }
}