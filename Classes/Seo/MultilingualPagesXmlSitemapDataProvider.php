<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Seo;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Seo\XmlSitemap\PagesXmlSitemapDataProvider;

/**
 * Emits pages-sitemap URLs for every enabled site language (EN/DE/FR on the demo).
 */
final class MultilingualPagesXmlSitemapDataProvider extends PagesXmlSitemapDataProvider
{
    protected function generateItems(): void
    {
        $site = $this->request->getAttribute('site');
        if ($site === null) {
            parent::generateItems();
            return;
        }

        $context = GeneralUtility::makeInstance(Context::class);
        $previous = $context->getAspect('language');
        $merged = [];

        foreach ($site->getLanguages() as $language) {
            if (!$language->isEnabled()) {
                continue;
            }
            $context->setAspect('language', LanguageAspectFactory::createFromSiteLanguage($language));
            $this->request = $this->request->withAttribute('language', $language);
            $this->cObj->setRequest($this->request);
            $this->items = [];
            parent::generateItems();
            foreach ($this->items as &$item) {
                $item['loc'] = $this->locationForPageInLanguage((int)$item['uid'], $language);
            }
            unset($item);
            $merged = array_merge($merged, $this->items);
        }

        $context->setAspect('language', $previous);
        $this->items = array_values(array_filter(
            $merged,
            fn(array $item): bool => !$this->isNewsDetailMountPage((int)($item['uid'] ?? 0))
        ));
    }

    private function isNewsDetailMountPage(int $pageUid): bool
    {
        if ($pageUid <= 0) {
            return false;
        }
        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $slug = (string)$qb
            ->select('slug')
            ->from('pages')
            ->where($qb->expr()->eq('uid', $pageUid), $qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchOne();
        return in_array($slug, ['/blog/article', '/de/blog/artikel', '/fr/blog/article'], true);
    }

    private function locationForPageInLanguage(int $pageUid, SiteLanguage $language): string
    {
        $site = $this->request->getAttribute('site');
        if ($site === null) {
            return '';
        }
        try {
            $uri = $site->getRouter()->generateUri($pageUid, ['_language' => $language]);
            return (string)$uri;
        } catch (\Throwable) {
            return $this->cObj->createUrl([
                'parameter' => $pageUid,
                'forceAbsoluteUrl' => 1,
            ]);
        }
    }

    protected function defineUrl(array $data): array
    {
        $data['loc'] = (string)($data['loc'] ?? '');
        if ($data['loc'] !== '') {
            return $data;
        }
        return parent::defineUrl($data);
    }
}