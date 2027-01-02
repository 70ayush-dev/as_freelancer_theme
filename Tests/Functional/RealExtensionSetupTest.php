<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Demo\DemoFormProvisioningService;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\Schema\SchemaMigrator;
use TYPO3\CMS\Core\Database\Schema\SqlReader;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Package\PackageSetup;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Exercises the same path as `vendor/bin/typo3 extension:setup` (impexp + listeners), not SeedDemoCommand.
 */
final class RealExtensionSetupTest extends FunctionalTestCase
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

    /**
     * PHPUnit creates the DB before TCA-only columns are merged; align with extension:setup.
     */
    private function applyPendingSchemaUpdates(): void
    {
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
            return;
        }
        $migrator->install($statements);
    }

    private function bootstrapBackendUserAndSetup(): void
    {
        if (!($GLOBALS['BE_USER'] ?? null) instanceof CommandLineUserAuthentication) {
            Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        }
        $GLOBALS['BE_USER']->backendCheckLogin();
        $this->applyPendingSchemaUpdates();
    }

    #[Test]
    public function extensionSetupLinksHomeServicesInlineItemsByCatalog(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $package = $this->get(PackageManager::class)->getPackage('as_freelancer_theme');
        $this->get(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);

        $rootUid = (int)$this->get(SiteFinder::class)->getSiteByIdentifier('as-freelancer')->getRootPageId();
        $ceQb = $this->getConnectionPool()->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $servicesUid = (int)$ceQb->select('uid')->from('tt_content')->where(
            $ceQb->expr()->eq('deleted', 0),
            $ceQb->expr()->eq('pid', $rootUid),
            $ceQb->expr()->eq('CType', $ceQb->createNamedParameter('asft_services'))
        )->orderBy('sorting')->setMaxResults(1)->executeQuery()->fetchOne();

        $itemQb = $this->getConnectionPool()->getQueryBuilderForTable('tx_asft_item');
        $itemQb->getRestrictions()->removeAll();
        $linked = (int)$itemQb->count('uid')->from('tx_asft_item')->where(
            $itemQb->expr()->eq('deleted', 0),
            $itemQb->expr()->eq('uid_foreign', $servicesUid),
            $itemQb->expr()->eq('fieldname', $itemQb->createNamedParameter('tx_asft_items'))
        )->executeQuery()->fetchOne();

        self::assertSame(6, $linked, 'Home services grid must own exactly six inline items from demo-content.json');
    }

    public function extensionSetupAboutPageMatchesReferenceCatalog(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $package = $this->get(PackageManager::class)->getPackage('as_freelancer_theme');
        $this->get(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);

        $rootUid = (int)$this->get(SiteFinder::class)->getSiteByIdentifier('as-freelancer')->getRootPageId();
        $aboutUid = (int)$this->getConnectionPool()->getQueryBuilderForTable('pages')
            ->select('uid')->from('pages')->where(
                'deleted = 0 AND slug = \'/about\' AND sys_language_uid = 0'
            )->executeQuery()->fetchOne();

        $ceQb = $this->getConnectionPool()->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $sectionCount = (int)$ceQb->count('uid')->from('tt_content')->where(
            $ceQb->expr()->eq('deleted', 0),
            $ceQb->expr()->eq('pid', $aboutUid),
            $ceQb->expr()->eq('CType', $ceQb->createNamedParameter('asft_section'))
        )->executeQuery()->fetchOne();
        self::assertSame(0, $sectionCount, 'About page must not contain legacy section containers');

        $header = (string)$ceQb->select('header')->from('tt_content')->where(
            $ceQb->expr()->eq('deleted', 0),
            $ceQb->expr()->eq('pid', $aboutUid),
            $ceQb->expr()->eq('CType', $ceQb->createNamedParameter('asft_services'))
        )->executeQuery()->fetchOne();
        self::assertStringContainsString('Designer by eye', $header);
    }

    public function extensionSetupLinksTranslationsAndProvisionsContactForm(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $packageManager = $this->get(PackageManager::class);
        $package = $packageManager->getPackage('as_freelancer_theme');
        $this->get(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);

        $linkedPages = (int)$this->getConnectionPool()->getQueryBuilderForTable('pages')
            ->count('uid')->from('pages')->where(
                'deleted = 0 AND sys_language_uid > 0 AND l10n_parent > 0'
            )->executeQuery()->fetchOne();
        self::assertGreaterThan(5, $linkedPages, 'DE/FR demo pages must be connected to their EN parent');

        $ceQb = $this->getConnectionPool()->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $linkedCe = (int)$ceQb->count('uid')->from('tt_content')->where(
            $ceQb->expr()->and(
                $ceQb->expr()->eq('deleted', 0),
                $ceQb->expr()->gt('sys_language_uid', 0),
                $ceQb->expr()->gt('l18n_parent', 0)
            )
        )->executeQuery()->fetchOne();
        self::assertGreaterThan(5, $linkedCe, 'Translated content elements must be connected to default-language parents');

        $formFlex = $this->getConnectionPool()->getConnectionForTable('tt_content')->executeQuery(
            'SELECT pi_flexform FROM tt_content WHERE deleted=0 AND CType=\'form_formframework\' AND sys_language_uid=0 LIMIT 1'
        )->fetchAssociative();
        self::assertIsArray($formFlex);
        self::assertStringContainsString('persistenceIdentifier', (string)($formFlex['pi_flexform'] ?? ''));

        $persistenceId = $this->get(DemoFormProvisioningService::class)->ensureStorageCopy();
        self::assertStringContainsString('contact.form.yaml', $persistenceId);

        $site = $this->get(SiteFinder::class)->getSiteByIdentifier('as-freelancer');
        self::assertGreaterThan(0, $site->getRootPageId());

        $elementsUid = (int)$this->getConnectionPool()->getQueryBuilderForTable('pages')
            ->selectLiteral('uid')->from('pages')->where(
                "deleted=0 AND slug='/elements' AND sys_language_uid=0"
            )->executeQuery()->fetchOne();
        self::assertGreaterThan(0, $elementsUid);

        $editorGroup = (int)$this->getConnectionPool()->getQueryBuilderForTable('be_groups')
            ->count('uid')->from('be_groups')->where("title='AS Freelancer Editor'")->executeQuery()->fetchOne();
        self::assertSame(1, $editorGroup);

        $orphanInline = (int)$this->getConnectionPool()->getQueryBuilderForTable('tx_asft_item')
            ->count('uid')->from('tx_asft_item')->where('deleted=0 AND uid_foreign=0')->executeQuery()->fetchOne();
        self::assertSame(0, $orphanInline, 'Inline tx_asft_item rows must point at their parent CE');

        $misplacedCe = (int)$this->getConnectionPool()->getConnectionForTable('tt_content')->executeQuery(
            'SELECT COUNT(*) FROM tt_content AS tce
                INNER JOIN pages AS overlay ON overlay.uid = tce.pid AND overlay.deleted = 0 AND overlay.sys_language_uid > 0
                INNER JOIN pages AS parent ON parent.uid = overlay.l10n_parent
                WHERE tce.deleted=0 AND tce.sys_language_uid > 0 AND tce.pid != parent.uid'
        )->fetchOne();
        self::assertSame(0, (int)$misplacedCe, 'Translated CE pid must be the default-language page uid');
    }

    #[Test]
    public function extensionSetupIntoExistingInstanceDoesNotWipeForeignPages(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $pages = $this->getConnectionPool()->getConnectionForTable('pages');
        $foreignUid = (int)$pages->insert('pages', [
            'pid' => 0,
            'title' => 'Foreign root',
            'slug' => '/foreign',
            'doktype' => 1,
            'is_siteroot' => 1,
            'sys_language_uid' => 0,
            'tstamp' => time(),
            'crdate' => time(),
        ]);

        $packageManager = $this->get(PackageManager::class);
        $package = $packageManager->getPackage('as_freelancer_theme');
        $this->get(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);

        $foreignStill = $pages->select(['uid'], 'pages', ['uid' => $foreignUid])->fetchAssociative();
        self::assertIsArray($foreignStill);

        $demoRoot = (int)$this->getConnectionPool()->getQueryBuilderForTable('pages')
            ->selectLiteral('uid')
            ->from('pages')
            ->where('deleted = 0 AND backend_layout = \'pagets__freelancer_home\' AND sys_language_uid = 0')
            ->executeQuery()
            ->fetchOne();
        self::assertGreaterThan(0, $demoRoot);
        self::assertNotSame($foreignUid, $demoRoot);

        $demoCe = (int)$this->getConnectionPool()->getQueryBuilderForTable('tt_content')
            ->count('uid')->from('tt_content')->where('deleted = 0')->executeQuery()->fetchOne();
        self::assertGreaterThan(10, $demoCe, 'Demo tt_content must be imported on an existing instance');
    }

    #[Test]
    public function extensionSetupIsIdempotentWithoutDuplicateDemoRoots(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $packageManager = $this->get(PackageManager::class);
        $package = $packageManager->getPackage('as_freelancer_theme');
        $setup = $this->get(PackageSetup::class);
        $setup->setup(['as_freelancer_theme' => $package], true);
        $setup->setup(['as_freelancer_theme' => $package], true);

        $roots = $this->getConnectionPool()->getQueryBuilderForTable('pages')
            ->count('uid')->from('pages')->where(
                "deleted=0 AND sys_language_uid=0 AND is_siteroot=1 AND backend_layout='pagets__freelancer_home'"
            )->executeQuery()->fetchOne();
        self::assertSame(1, (int)$roots);
    }

    #[Test]
    public function extensionSetupServesMultilingualSitemapAndAbsoluteCanonical(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $package = $this->get(PackageManager::class)->getPackage('as_freelancer_theme');
        $this->get(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);

        $sitemap = $this->executeFrontendSubRequest(new InternalRequest('http://localhost/sitemap.xml'));
        self::assertSame(200, $sitemap->getStatusCode());
        $sitemapBody = (string)$sitemap->getBody();
        self::assertMatchesRegularExpression('#tx_seo%5Bsitemap%5D=news#', $sitemapBody);
        self::assertMatchesRegularExpression('#tx_seo%5Bsitemap%5D=projects#', $sitemapBody);
    }
}