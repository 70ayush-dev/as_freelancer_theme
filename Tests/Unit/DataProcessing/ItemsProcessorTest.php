<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Unit\DataProcessing;

use AS\AsFreelancerTheme\DataProcessing\ItemsProcessor;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ItemsProcessorTest extends UnitTestCase
{
    private ItemsProcessor $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new ItemsProcessor(
            $this->createMock(ConnectionPool::class),
            $this->createMock(Context::class),
            $this->createMock(FileRepository::class),
        );
    }

    private function createContentObject(array $data): ContentObjectRenderer
    {
        $cObj = $this->getMockBuilder(ContentObjectRenderer::class)
            ->disableOriginalConstructor()
            ->getMock();
        $cObj->data = $data;
        return $cObj;
    }

    #[Test]
    public function emptyRecordYieldsNoItemsOrCategories(): void
    {
        $result = $this->subject->process($this->createContentObject(['uid' => 0]), [], [], ['data' => ['uid' => 0]]);

        self::assertSame([], $result['items']);
        self::assertSame([], $result['categories']);
        self::assertSame([], $result['rotatingWords']);
        self::assertSame('[]', $result['rotatingWordsJson']);
        self::assertSame([], $result['marquee']);
    }

    #[Test]
    public function legacyFlexFormItemsAreParsedWithLimitAndCategories(): void
    {
        $processed = [
            'data' => [
                'uid' => 0,
                'CType' => 'asft_projects',
                'tx_asft_item_limit' => 1,
                'tx_asft_rotating_words' => 'design, build, ship',
                'tx_asft_marquee' => '',
            ],
            'flex' => [
                'settings' => [
                    'items' => "Alpha | Alpha text | tag1 | websites\nBeta | Beta text | tag2 | branding",
                    'marquee' => 'One, Two',
                ],
            ],
        ];

        $result = $this->subject->process($this->createContentObject($processed['data']), [], [], $processed);

        self::assertCount(1, $result['items']);
        self::assertSame('Alpha', $result['items'][0]['title']);
        self::assertSame(['websites' => 'Websites'], $result['categories']);
        self::assertSame(['design', 'build', 'ship'], $result['rotatingWords']);
        self::assertSame(['One', 'Two'], $result['marquee']);
    }

    #[Test]
    public function faqSchemaIsBuiltForCompleteQuestionAnswerPairs(): void
    {
        $processed = [
            'data' => ['uid' => 0, 'CType' => 'asft_faq'],
            'flex' => [
                'settings' => [
                    'items' => "Q1 | A1\n | empty answer\nQ2 | ",
                ],
            ],
        ];

        $result = $this->subject->process($this->createContentObject($processed['data']), [], [], $processed);

        self::assertArrayHasKey('faqSchemaJson', $result);
        $decoded = json_decode((string)$result['faqSchemaJson'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('FAQPage', $decoded['@type']);
        self::assertCount(1, $decoded['mainEntity']);
        self::assertSame('Q1', $decoded['mainEntity'][0]['name']);
    }

    #[Test]
    public function statSuffixIsParsedFromLegacyItemTitle(): void
    {
        $processed = [
            'data' => ['uid' => 0, 'CType' => 'asft_stats'],
            'flex' => ['settings' => ['items' => '120+ | Happy clients']],
        ];

        $result = $this->subject->process($this->createContentObject($processed['data']), [], [], $processed);

        self::assertSame(120, $result['items'][0]['countNumber']);
        self::assertSame('+', $result['items'][0]['countSuffix']);
    }
}