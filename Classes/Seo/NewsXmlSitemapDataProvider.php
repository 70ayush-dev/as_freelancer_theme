<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Seo;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Seo\XmlSitemap\AbstractXmlSitemapDataProvider;

/**
 * Adds EXT:news speaking URLs to the XML sitemap.
 */
final class NewsXmlSitemapDataProvider extends AbstractXmlSitemapDataProvider
{
    private int $newsFolderPid = 0;

    private int $detailPageId = 0;

    public function __construct(
        ServerRequestInterface $request,
        string $key,
        array $config = [],
        ?ContentObjectRenderer $cObj = null,
    ) {
        parent::__construct($request, $key, $config, $cObj);
        $this->newsFolderPid = (int)($config['pid'] ?? 0);
        $this->detailPageId = (int)($config['detailPageId'] ?? 0);
        $this->generateItems();
    }

    protected function generateItems(): void
    {
        $pid = $this->newsFolderPid;
        $detailPageId = $this->detailPageId;
        if ($pid <= 0 || $detailPageId <= 0) {
            return;
        }
        $qb = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_news_domain_model_news');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'path_segment', 'tstamp', 'sys_language_uid', 'l10n_parent', 'hidden', 'deleted')
            ->from('tx_news_domain_model_news')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('hidden', 0),
                $qb->expr()->eq('pid', $qb->createNamedParameter($pid)),
                $qb->expr()->eq('sys_language_uid', 0)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        foreach ($rows as $row) {
            $segment = trim((string)($row['path_segment'] ?? ''));
            if ($segment === '') {
                continue;
            }
            $baseUrl = rtrim($this->cObj->createUrl([
                'parameter' => $detailPageId,
                'forceAbsoluteUrl' => 1,
            ]), '/');
            $url = $baseUrl . '/' . rawurlencode($segment);
            $this->items[] = [
                'loc' => $url,
                'lastMod' => (int)$row['tstamp'],
            ];
        }
    }
}