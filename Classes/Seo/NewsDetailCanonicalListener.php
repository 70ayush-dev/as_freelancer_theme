<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Seo;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Seo\Event\ModifyUrlForCanonicalTagEvent;

/**
 * When a news article is rendered, the canonical URL must include the article slug (not the bare detail mount).
 */
final class NewsDetailCanonicalListener
{
    public function __construct(
        private readonly AbsoluteUrlMetaListener $absoluteUrlMetaListener,
    ) {}

    #[AsEventListener(after: AbsoluteUrlMetaListener::class)]
    public function __invoke(ModifyUrlForCanonicalTagEvent $event): void
    {
        $request = $event->getRequest();
        $normalized = $request->getAttribute('normalizedParams');
        if (!$normalized instanceof NormalizedParams) {
            return;
        }
        $requestPath = (string)parse_url($normalized->getRequestUrl(), PHP_URL_PATH);
        $canonical = $event->getUrl();
        $canonicalPath = (string)parse_url($canonical, PHP_URL_PATH);
        if ($requestPath === '' || $canonicalPath === '' || strlen($requestPath) <= strlen($canonicalPath)) {
            return;
        }
        if (!str_starts_with($requestPath, rtrim($canonicalPath, '/') . '/')) {
            return;
        }
        $event->setUrl($this->absoluteUrlMetaListener->makeAbsolute($request, $requestPath));
    }
}