<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional\Domain\Repository;

use AS\AsFreelancerTheme\Domain\Repository\ProjectRepository;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class ProjectRepositoryTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'typo3/cms-extbase',
        'typo3/cms-fluid-styled-content',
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
    public function importCsvFixturesSupportsCategoryFilterAndLimit(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/pages_sysfolder.csv');
        $this->importCSVDataSet(__DIR__ . '/../../Fixtures/tx_asft_project.csv');

        $repository = GeneralUtility::makeInstance(ProjectRepository::class);

        $all = $repository->findFiltered([1]);
        self::assertCount(2, $all);

        $websites = $repository->findFiltered([1], 'websites');
        self::assertCount(1, $websites);
        self::assertSame('Site Alpha', $websites->getFirst()->getTitle());

        $limited = $repository->findFiltered([1], '', 1);
        self::assertCount(1, $limited);

        $ignoredCategory = $repository->findFiltered([1], 'all', 0);
        self::assertCount(2, $ignoredCategory);
    }
}