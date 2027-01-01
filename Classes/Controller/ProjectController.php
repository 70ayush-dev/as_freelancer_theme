<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Controller;

use AS\AsFreelancerTheme\Domain\Model\Project;
use AS\AsFreelancerTheme\Domain\Repository\ProjectRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;
use TYPO3\CMS\Core\PageTitle\PageTitleProviderManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class ProjectController extends ActionController
{
    public function __construct(
        private readonly ProjectRepository $projectRepository,
        private readonly MetaTagManagerRegistry $metaTagManagerRegistry,
    ) {}

    public function listAction(): ResponseInterface
    {
        $contentObject = $this->request->getAttribute('currentContentObject');
        $data = $contentObject ? $contentObject->data : [];
        $storagePids = GeneralUtility::intExplode(',', (string)($data['pages'] ?? ''), true);
        $category = trim((string)($data['tx_asft_category'] ?? ''));
        $limit = (int)($data['tx_asft_item_limit'] ?? 0);
        $showFilters = (bool)($data['tx_asft_show_filters'] ?? true);

        $projects = $this->projectRepository->findFiltered($storagePids, $category, $limit);
        $categories = [];
        foreach ($projects as $p) {
            $cat = $p->getCategory();
            if ($cat !== '' && !in_array($cat, $categories, true)) {
                $categories[] = $cat;
            }
        }

        $this->view->assignMultiple([
            'data' => $data,
            'projects' => $projects,
            'categories' => $categories,
            'showFilters' => $showFilters && $category === '',
        ]);
        return $this->htmlResponse();
    }

    public function showAction(Project $project): ResponseInterface
    {
        $contentObject = $this->request->getAttribute('currentContentObject');
        $data = $contentObject ? $contentObject->data : [];
        $storagePids = GeneralUtility::intExplode(',', (string)($data['pages'] ?? ''), true);
        $all = $this->projectRepository->findFiltered($storagePids)->toArray();

        $prev = null;
        $next = null;
        foreach ($all as $idx => $item) {
            if ($item->getUid() === $project->getUid()) {
                $prev = $all[$idx - 1] ?? null;
                $next = $all[$idx + 1] ?? null;
                break;
            }
        }

        // Apply SEO meta tags from project record
        $seoDesc = trim($project->getSeoDescription()) !== '' ? $project->getSeoDescription() : $project->getTeaser();
        if ($seoDesc !== '') {
            $this->metaTagManagerRegistry->getManagerForProperty('description')->addProperty('description', $seoDesc, [], true);
            $this->metaTagManagerRegistry->getManagerForProperty('og:description')->addProperty('og:description', $seoDesc, [], true);
        }
        $seoTitle = trim($project->getSeoTitle()) !== '' ? $project->getSeoTitle() : $project->getTitle();
        $this->metaTagManagerRegistry->getManagerForProperty('og:title')->addProperty('og:title', $seoTitle, [], true);

        // Build CreativeWork JSON-LD payload
        $site = $this->request->getAttribute('site');
        $settings = $site ? $site->getSettings() : null;
        $authorName = $settings ? (string)$settings->get('freelancer.name', 'Alex Carter') : 'Alex Carter';
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $project->getTitle(),
            'description' => $seoDesc,
            'url' => (string)$this->request->getUri(),
            'creator' => ['@type' => 'Person', 'name' => $authorName],
        ];
        if ($project->getYear() !== '') {
            $jsonLd['copyrightYear'] = $project->getYear();
        }
        if ($project->getServiceTags() !== []) {
            $jsonLd['keywords'] = implode(', ', $project->getServiceTags());
        }
        if ($project->getClient() !== '') {
            $jsonLd['about'] = $project->getClient();
        }
        $img = $project->getOgImage() ?? $project->getMainImage();
        if ($img !== null) {
            $pubUrl = $img->getOriginalResource()->getPublicUrl();
            if ($pubUrl !== null) {
                $jsonLd['image'] = $pubUrl;
            }
        }

        $this->view->assignMultiple([
            'data' => $data,
            'project' => $project,
            'prevProject' => $prev,
            'nextProject' => $next,
            'creativeWorkJsonLd' => json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
        return $this->htmlResponse();
    }
}
