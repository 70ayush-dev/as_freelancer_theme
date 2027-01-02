<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Seo;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Typolink\LinkFactory;
use TYPO3\CMS\Seo\XmlSitemap\AbstractXmlSitemapDataProvider;

/**
 * Adds tx_asft_project speaking URLs to the XML sitemap.
 */
final class ProjectXmlSitemapDataProvider extends AbstractXmlSitemapDataProvider
{
    private int $projectsFolderPid = 0;

    private int $portfolioDetailPageUid = 0;

    public function __construct(
        ServerRequestInterface $request,
        string $key,
        array $config = [],
        ?ContentObjectRenderer $cObj = null,
    ) {
        parent::__construct($request, $key, $config, $cObj);
        $this->projectsFolderPid = (int)($config['pid'] ?? 0);
        $this->portfolioDetailPageUid = (int)($config['detailPageId'] ?? 0);
        $this->generateItems();
    }

    protected function generateItems(): void
    {
        $pid = $this->projectsFolderPid;
        $detailPageId = $this->portfolioDetailPageUid;
        if ($pid <= 0 || $detailPageId <= 0) {
            return;
        }
        $pool = GeneralUtility::makeInstance(ConnectionPool::class);
        $qb = $pool->getQueryBuilderForTable('tx_asft_project');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'slug', 'tstamp', 'sys_language_uid', 'l10n_parent')
            ->from('tx_asft_project')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('pid', $qb->createNamedParameter($pid))
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $linkFactory = GeneralUtility::makeInstance(LinkFactory::class);

        foreach ($rows as $row) {
            if ((int)$row['sys_language_uid'] !== 0) {
                continue;
            }
            $url = $this->cObj->createUrl([
                'parameter' => $detailPageId,
                'queryParameters' => [
                    'tx_asfreelancertheme_projectlist' => [
                        'action' => 'show',
                        'controller' => 'Project',
                        'project' => (int)$row['uid'],
                    ],
                ],
                'forceAbsoluteUrl' => 1,
            ]);
            $this->items[] = [
                'loc' => $url,
                'lastMod' => (int)$row['tstamp'],
            ];
        }
    }
}