<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\ViewHelpers;

use AS\AsFreelancerTheme\Seo\StructuredDataEncoder;
use GeorgRinger\News\Domain\Model\News;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * JSON-LD Article block for EXT:news detail templates.
 */
final class ArticleJsonLdViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function initializeArguments(): void
    {
        $this->registerArgument('newsItem', News::class, 'News record', true);
    }

    public function render(): string
    {
        /** @var News $newsItem */
        $newsItem = $this->arguments['newsItem'];
        $published = $newsItem->getDatetime();
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $newsItem->getTitle(),
            'datePublished' => $published?->format('c') ?? '',
            'description' => $newsItem->getTeaser() ?? '',
        ];
        if ($newsItem->getAuthor() !== '') {
            $data['author'] = ['@type' => 'Person', 'name' => $newsItem->getAuthor()];
        }
        return StructuredDataEncoder::encode($data);
    }
}