<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Seo;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Seo\Event\ModifyUrlForCanonicalTagEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Ensures canonical and hreflang URLs use the current site origin (scheme + host).
 */
final class AbsoluteUrlMetaListener
{
    #[AsEventListener]
    public function absolutizeCanonical(ModifyUrlForCanonicalTagEvent $event): void
    {
        $href = trim($event->getUrl());
        if ($href === '') {
            $href = $this->buildCanonicalForCurrentPage($event->getRequest());
            if ($href === '') {
                return;
            }
            $event->setUrl($href);
        }
        $event->setUrl($this->makeAbsolute($event->getRequest(), $href));
    }

    private function buildCanonicalForCurrentPage(\Psr\Http\Message\ServerRequestInterface $request): string
    {
        $routing = $request->getAttribute('routing');
        $pageUid = 0;
        if ($routing instanceof PageArguments) {
            $pageUid = $routing->getPageId();
        }
        if ($pageUid <= 0) {
            return '';
        }
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        return $cObj->createUrl([
            'parameter' => $pageUid,
            'forceAbsoluteUrl' => 1,
        ]);
    }

    public function makeAbsolute(ServerRequestInterface $request, string $url): string
    {
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }
        $normalized = $request->getAttribute('normalizedParams');
        if ($normalized instanceof NormalizedParams) {
            return rtrim($normalized->getSiteUrl(), '/') . '/' . ltrim($url, '/');
        }
        $uri = $request->getUri();
        $origin = $uri->getScheme() . '://' . $uri->getHost();
        $port = $uri->getPort();
        if ($port && !in_array($port, [80, 443], true)) {
            $origin .= ':' . $port;
        }
        return $origin . '/' . ltrim($url, '/');
    }
}