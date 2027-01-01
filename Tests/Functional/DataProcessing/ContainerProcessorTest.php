<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional\DataProcessing;

use AS\AsFreelancerTheme\DataProcessing\ContainerProcessor;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class ContainerProcessorTest extends FunctionalTestCase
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
    public function loadsChildContentElementsByColumn(): void
    {
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/pages_sysfolder.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tt_content_container.csv');

        $processor = GeneralUtility::makeInstance(ContainerProcessor::class);
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->data = ['CType' => 'asft_grid2', 'uid' => 100];

        $result = $processor->process($cObj, [], [], []);

        self::assertCount(1, $result['columns'][1]);
        self::assertCount(1, $result['columns'][2]);
        self::assertSame('text', $result['columns'][1][0]['CType']);
    }
}