<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\DataProcessing;

use AS\AsFreelancerTheme\Demo\DemoPageCatalog;
use AS\AsFreelancerTheme\Seo\AbsoluteUrlMetaListener;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use TYPO3\CMS\Frontend\Typolink\LinkFactory;

/**
 * Builds llms.txt link lines with absolute URLs for the active site language.
 */
final class LlmsSiteDataProcessor implements DataProcessorInterface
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
        if (!$site instanceof Site) {
            return $processedData;
        }

        $languageId = (int)$request->getAttribute('language')?->getLanguageId();
        $rootUid = $site->getRootPageId();
        $linkFactory = GeneralUtility::makeInstance(LinkFactory::class);
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);

        $lines = [];
        foreach (['home', 'about', 'portfolio', 'services', 'pricing', 'blog', 'contact'] as $key) {
            $uid = $this->resolvePageUid($rootUid, $key, $languageId);
            if ($uid <= 0) {
                continue;
            }
            $title = DemoPageCatalog::PAGES[$key]['title'] ?? ucfirst($key);
            if ($languageId > 0) {
                $tr = DemoPageCatalog::pageTranslations()[$key][$languageId] ?? null;
                if ($tr !== null) {
                    $title = $tr[0];
                }
            }
            $url = $linkFactory->create('', [
                'parameter' => 't3://page?uid=' . $uid,
                'forceAbsoluteUrl' => 1,
            ], $cObj)->getUrl();
            if ($url !== '' && !str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                $url = GeneralUtility::makeInstance(AbsoluteUrlMetaListener::class)->makeAbsolute($request, $url);
            }
            $lines[] = '- ' . $url . ' ' . $title;
        }

        $processedData['llmsPageLines'] = implode("\n", $lines);
        return $processedData;
    }

    private function resolvePageUid(int $rootUid, string $key, int $languageId): int
    {
        $slug = DemoPageCatalog::slugFor($key, $languageId);
        if ($slug === '' && $key === 'home') {
            return $languageId === 0 ? $rootUid : $this->findLanguageHomeUid($rootUid, $languageId);
        }
        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', $languageId),
            $qb->expr()->eq('slug', $qb->createNamedParameter($slug))
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        if ($row !== false) {
            return (int)$row['uid'];
        }
        if ($languageId === 0 && $key === 'home') {
            return $rootUid;
        }
        return 0;
    }

    private function findLanguageHomeUid(int $rootUid, int $languageId): int
    {
        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', $languageId),
            $qb->expr()->eq('l10n_parent', $rootUid)
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    private function getRequest(): ?ServerRequestInterface
    {
        return $GLOBALS['TYPO3_REQUEST'] ?? null;
    }
}