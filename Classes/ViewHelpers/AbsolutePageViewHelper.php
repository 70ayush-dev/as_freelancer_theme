<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\ViewHelpers;

use AS\AsFreelancerTheme\Seo\AbsoluteUrlMetaListener;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Builds a scheme+host absolute page URL even when the site base is `/`.
 */
final class AbsolutePageViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('pageUid', 'int', 'Page uid (defaults to current page)', false, 0);
    }

    public function render(): string
    {
        $request = $this->resolveRequest();
        if ($request === null) {
            return '';
        }
        $pageUid = (int)($this->arguments['pageUid'] ?? 0);
        if ($pageUid <= 0) {
            $routing = $request->getAttribute('routing');
            if ($routing instanceof PageArguments) {
                $pageUid = $routing->getPageId();
            }
        }
        if ($pageUid <= 0) {
            return '';
        }
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $relative = $cObj->createUrl(['parameter' => $pageUid]);
        if ($relative === '') {
            return '';
        }
        return GeneralUtility::makeInstance(AbsoluteUrlMetaListener::class)
            ->makeAbsolute($request, $relative);
    }

    private function resolveRequest(): ?ServerRequestInterface
    {
        if ($this->renderingContext->hasAttribute(ServerRequestInterface::class)) {
            return $this->renderingContext->getAttribute(ServerRequestInterface::class);
        }
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        return $request instanceof ServerRequestInterface ? $request : null;
    }
}