<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Seo;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Frontend\Event\ModifyHrefLangTagsEvent;

final class AbsoluteHrefLangListener
{
    public function __construct(
        private readonly AbsoluteUrlMetaListener $absoluteUrlMetaListener,
    ) {}

    #[AsEventListener(after: 'typo3-seo/hreflangGenerator')]
    public function __invoke(ModifyHrefLangTagsEvent $event): void
    {
        $request = $event->getRequest();
        $hrefLangs = [];
        foreach ($event->getHrefLangs() as $hreflang => $href) {
            if (!is_string($href)) {
                continue;
            }
            $hrefLangs[$hreflang] = $this->absoluteUrlMetaListener->makeAbsolute($request, $href);
        }
        $event->setHrefLangs($hrefLangs);
    }
}