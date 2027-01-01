<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Unit\DataProcessing;

use AS\AsFreelancerTheme\DataProcessing\ContainerProcessor;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ContainerProcessorTest extends UnitTestCase
{
    #[Test]
    public function nonContainerContentTypeIsIgnored(): void
    {
        $subject = new ContainerProcessor(
            $this->createMock(ConnectionPool::class),
            new Context()
        );
        $cObj = $this->getMockBuilder(ContentObjectRenderer::class)->disableOriginalConstructor()->getMock();
        $cObj->data = ['CType' => 'text', 'uid' => 42];
        $input = ['existing' => true];

        $result = $subject->process($cObj, [], [], $input);

        self::assertSame($input, $result);
    }

    #[Test]
    public function containerWithMissingUidReturnsEmptyColumns(): void
    {
        $subject = new ContainerProcessor(
            $this->createMock(ConnectionPool::class),
            new Context()
        );
        $cObj = $this->getMockBuilder(ContentObjectRenderer::class)->disableOriginalConstructor()->getMock();
        $cObj->data = ['CType' => 'asft_grid2', 'uid' => 0];

        $result = $subject->process($cObj, [], [], []);

        self::assertSame([1 => [], 2 => [], 3 => []], $result['columns']);
    }
}