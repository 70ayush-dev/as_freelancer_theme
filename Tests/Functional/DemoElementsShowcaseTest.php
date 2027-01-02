<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Demo\ThemeCTypeCatalog;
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

final class DemoElementsShowcaseTest extends FunctionalTestCase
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
    public function elementsPageContainsEveryThemeContentTypeAndRenders(): void
    {
        $this->bootstrapBackendUserAndSetup();
        $package = $this->get(PackageManager::class)->getPackage('as_freelancer_theme');
        $this->get(PackageSetup::class)->setup(['as_freelancer_theme' => $package], true);

        $rootUid = (int)$this->get(SiteFinder::class)->getSiteByIdentifier('as-freelancer')->getRootPageId();

        $pageQb = $this->getConnectionPool()->getQueryBuilderForTable('pages');
        $pageQb->getRestrictions()->removeAll();
        $elementsPid = (int)$pageQb->select('uid')->from('pages')->where(
            $pageQb->expr()->eq('deleted', 0),
            $pageQb->expr()->eq('sys_language_uid', 0),
            $pageQb->expr()->eq('pid', $rootUid),
            $pageQb->expr()->eq('slug', $pageQb->createNamedParameter('/elements'))
        )->setMaxResults(1)->executeQuery()->fetchOne();
        self::assertGreaterThan(0, $elementsPid, 'Demo import must create the /elements page');

        $ceQb = $this->getConnectionPool()->getQueryBuilderForTable('tt_content');
        $ceQb->getRestrictions()->removeAll();
        $present = $ceQb
            ->select('CType')
            ->from('tt_content')
            ->where(
                $ceQb->expr()->eq('deleted', 0),
                $ceQb->expr()->eq('pid', $elementsPid),
                $ceQb->expr()->eq('sys_language_uid', 0)
            )
            ->executeQuery()
            ->fetchFirstColumn();
        $present = array_unique(array_map('strval', $present));

        foreach (ThemeCTypeCatalog::themeContentTypes() as $cType) {
            self::assertContains(
                $cType,
                $present,
                'Elements showcase must include theme content type: ' . $cType
            );
        }

        $response = $this->executeFrontendSubRequest(new InternalRequest('/elements'));
        self::assertSame(200, $response->getStatusCode(), 'Frontend /elements must return HTTP 200');
    }
}