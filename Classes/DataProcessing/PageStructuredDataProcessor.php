<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\DataProcessing;

use AS\AsFreelancerTheme\Seo\StructuredDataEncoder;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Typolink\LinkFactory;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Builds page-level Schema.org @graph (Person, ProfessionalService, WebSite, BreadcrumbList).
 */
final class PageStructuredDataProcessor implements DataProcessorInterface
{
    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $request = $this->getRequest();
        if ($request === null) {
            return $processedData;
        }
        $site = $request->getAttribute('site');
        $language = $request->getAttribute('language');
        if ($site === null || !($language instanceof SiteLanguage)) {
            return $processedData;
        }
        $settings = $site->getSettings();
        $page = $processedData['data'] ?? [];
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);
        $linkFactory = GeneralUtility::makeInstance(LinkFactory::class);
        $homeUrl = $linkFactory->create('', [
            'parameter' => 't3://page?uid=' . $site->getRootPageId(),
            'forceAbsoluteUrl' => 1,
        ], $cObj)->getUrl();

        $name = (string)$settings->get('freelancer.name', '');
        $description = trim((string)($page['description'] ?? ''));
        if ($description === '') {
            $description = (string)$settings->get('freelancer.seo.description', '');
        }

        $sameAs = array_values(array_filter([
            (string)$settings->get('freelancer.social.linkedin', ''),
            (string)$settings->get('freelancer.social.github', ''),
            (string)$settings->get('freelancer.social.dribbble', ''),
            (string)$settings->get('freelancer.social.instagram', ''),
        ]));

        $breadcrumb = $processedData['breadcrumb'] ?? [];
        $breadcrumbs = [];
        $pos = 1;
        foreach ($breadcrumb as $crumb) {
            if (!is_array($crumb)) {
                continue;
            }
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => (string)($crumb['title'] ?? ''),
                'item' => (string)($crumb['link'] ?? ''),
            ];
        }

        $person = [
            '@type' => 'Person',
            'name' => $name,
            'jobTitle' => (string)$settings->get('freelancer.role', ''),
            'description' => (string)$settings->get('freelancer.tagline', ''),
            'url' => $homeUrl,
        ];
        if ((string)$settings->get('freelancer.email', '') !== '') {
            $person['email'] = 'mailto:' . (string)$settings->get('freelancer.email', '');
        }
        if ((string)$settings->get('freelancer.location', '') !== '') {
            $person['address'] = [
                '@type' => 'PostalAddress',
                'addressLocality' => (string)$settings->get('freelancer.location', ''),
            ];
        }
        if ($sameAs !== []) {
            $person['sameAs'] = $sameAs;
        }

        $graph = [
            $person,
            [
                '@type' => 'ProfessionalService',
                'name' => $name,
                'url' => $homeUrl,
                'description' => $description,
                'areaServed' => (string)$settings->get('freelancer.location', ''),
                'image' => (string)$settings->get('freelancer.seo.ogImage', ''),
            ],
            [
                '@type' => 'WebSite',
                'name' => $name,
                'url' => $homeUrl,
                'description' => (string)$settings->get('freelancer.seo.description', ''),
                'inLanguage' => $language->getHreflang(),
            ],
        ];
        if ($breadcrumbs !== []) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbs,
            ];
        }

        $processedData['pageStructuredDataJson'] = StructuredDataEncoder::encode([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ]);

        return $processedData;
    }

    private function getRequest(): ?ServerRequestInterface
    {
        return $GLOBALS['TYPO3_REQUEST'] ?? null;
    }
}