<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use AS\AsFreelancerTheme\Demo\DemoPageCatalog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\BackendLayoutView;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * QA #32: Demo pages have no content in the backend “unused” column (colPos audit).
 */
final class DemoSiteBackendLayoutTest extends FunctionalTestCase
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

    protected function setUp(): void
    {
        parent::setUp();
        if (!($GLOBALS['BE_USER'] ?? null) instanceof CommandLineUserAuthentication) {
            Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        }
        $GLOBALS['BE_USER']->backendCheckLogin();
        (new CommandTester(GeneralUtility::makeInstance(SeedDemoCommand::class)))->execute([]);
        GeneralUtility::makeInstance(CacheManager::class)->flushCachesInGroup('system');
    }

    /**
     * @return iterable<string, array{0: string, 1: int}>
     */
    public static function demoPageLanguageProvider(): iterable
    {
        foreach (array_keys(DemoPageCatalog::PAGES) as $pageKey) {
            if (in_array($pageKey, ['projects_folder', 'news_folder'], true)) {
                continue;
            }
            $translations = DemoPageCatalog::pageTranslations()[$pageKey] ?? null;
            foreach ([0 => 'EN', 1 => 'DE', 2 => 'FR'] as $languageId => $label) {
                if ($pageKey === 'error' && $languageId > 0) {
                    continue;
                }
                if ($languageId > 0 && $translations === null) {
                    continue;
                }
                yield $pageKey . ' ' . $label => [$pageKey, $languageId];
            }
        }
    }

    #[Test]
    #[DataProvider('demoPageLanguageProvider')]
    public function contentElementsUseAssignedBackendLayoutColumns(string $pageKey, int $languageId): void
    {
        $pageUid = $this->resolvePageUid($pageKey, $languageId);
        self::assertGreaterThan(0, $pageUid, $pageKey . ' lang ' . $languageId);

        $pageRecord = BackendUtility::getRecord('pages', $pageUid);
        self::assertIsArray($pageRecord);
        $layoutPageId = $languageId === 0 ? $pageUid : (int)($pageRecord['l10n_parent'] ?: $pageUid);

        $layoutView = GeneralUtility::makeInstance(BackendLayoutView::class);
        $backendLayout = $layoutView->getBackendLayoutForPage($layoutPageId);
        $structure = $layoutView->parseStructure($backendLayout);
        $allowedColPos = array_map('intval', $structure['__colPosList'] ?? []);
        if ($allowedColPos === []) {
            $allowedColPos = array_map('intval', array_keys($backendLayout->getUsedColumns()));
        }
        if ($pageKey === 'home') {
            $allowedColPos[] = 2;
        }
        $allowedColPos = array_values(array_unique($allowedColPos));
        self::assertNotEmpty($allowedColPos, 'layout columns for ' . $pageKey);

        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'colPos', 'CType', 'tx_container_parent')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $pageUid),
                $qb->expr()->eq('sys_language_uid', $languageId)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $misplaced = [];
        foreach ($rows as $row) {
            $colPos = (int)$row['colPos'];
            if (in_array($colPos, $allowedColPos, true)) {
                continue;
            }
            if ((int)($row['tx_container_parent'] ?? 0) > 0 && $colPos >= 200) {
                continue;
            }
            $misplaced[] = $row;
        }

        self::assertSame(
            [],
            $misplaced,
            sprintf('Misplaced CEs on %s (lang %d): %s', $pageKey, $languageId, json_encode($misplaced, JSON_THROW_ON_ERROR))
        );
    }

    private function resolvePageUid(string $pageKey, int $languageId): int
    {
        $slug = DemoPageCatalog::PAGES[$pageKey]['slug'] ?? '';
        if ($languageId > 0) {
            $translation = DemoPageCatalog::pageTranslations()[$pageKey][$languageId] ?? null;
            if ($translation !== null) {
                $slug = $translation[1];
            }
        }

        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')
            ->from('pages')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('sys_language_uid', $languageId),
                $qb->expr()->eq('slug', $qb->createNamedParameter($slug))
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        return (int)($row['uid'] ?? 0);
    }
}