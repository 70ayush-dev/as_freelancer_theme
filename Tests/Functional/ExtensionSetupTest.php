<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Site\Set\SetRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class ExtensionSetupTest extends FunctionalTestCase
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
    public function requiredTablesExistAndSiteSetIsRegistered(): void
    {
        $schemaManager = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable('tx_asft_project')
            ->createSchemaManager();
        $tables = $schemaManager->listTableNames();

        self::assertContains('tx_asft_item', $tables);
        self::assertContains('tx_asft_project', $tables);

        $registry = GeneralUtility::makeInstance(SetRegistry::class);
        $set = $registry->getSet('as/as-freelancer-theme');
        self::assertNotNull(
            $set,
            'Theme site set must be registered. Invalid sets: ' . json_encode($registry->getInvalidSets(), JSON_THROW_ON_ERROR)
        );

        $packageManager = $this->get(PackageManager::class);
        foreach (['news', 'seo', 'form', 'impexp', 'as_freelancer_theme'] as $extensionKey) {
            self::assertTrue($packageManager->isPackageActive($extensionKey), 'Extension ' . $extensionKey . ' must be active');
        }
    }
}