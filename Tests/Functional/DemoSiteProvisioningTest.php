<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use AS\AsFreelancerTheme\Demo\DemoSiteProvisioningService;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class DemoSiteProvisioningTest extends FunctionalTestCase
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

    #[Test]
    public function importProvisioningIsIdempotentAndUsesOwnSiteRoot(): void
    {
        $tester = new CommandTester(GeneralUtility::makeInstance(SeedDemoCommand::class));
        self::assertSame(0, $tester->execute([]));

        $service = $this->get(DemoSiteProvisioningService::class);
        $rootUid = $service->findDemoRootPageUid();
        self::assertGreaterThan(0, $rootUid);

        $page = $this->getConnectionPool()->getQueryBuilderForTable('pages')
            ->select('uid', 'is_siteroot', 'pid')
            ->from('pages')
            ->where('uid = ' . $rootUid)
            ->executeQuery()
            ->fetchAssociative();
        self::assertIsArray($page);
        self::assertSame(1, (int)$page['is_siteroot']);
        self::assertSame(0, (int)$page['pid']);

        $siteFile = Environment::getConfigPath() . '/sites/as-freelancer/config.yaml';
        self::assertFileExists($siteFile);
        $yaml = \Symfony\Component\Yaml\Yaml::parseFile($siteFile);
        self::assertSame($rootUid, (int)($yaml['rootPageId'] ?? 0));

        self::assertTrue($service->provisionFromImportedTree());
        self::assertTrue($service->provisionFromImportedTree());

        $registry = $this->get(Registry::class);
        self::assertSame(
            $rootUid,
            (int)$registry->get('extensionDataImport', DemoSiteProvisioningService::REGISTRY_PROVISIONED, 0)
        );

        $site = $this->get(SiteFinder::class)->getSiteByIdentifier('as-freelancer');
        self::assertSame($rootUid, $site->getRootPageId());
    }
}