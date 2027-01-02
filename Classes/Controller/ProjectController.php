<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Controller;

use AS\AsFreelancerTheme\Domain\Model\Project;
use AS\AsFreelancerTheme\Domain\Repository\ProjectRepository;
use AS\AsFreelancerTheme\Seo\StructuredDataEncoder;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Error\Http\PageNotFoundException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

class ProjectController extends ActionController
{
    public function __construct(
        private readonly ProjectRepository $projectRepository,
    ) {}

    public function listAction(): ResponseInterface
    {
        $data = $this->contentElementRow();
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
        $data = $this->contentElementRow();
        $storagePids = GeneralUtility::intExplode(',', (string)($data['pages'] ?? ''), true);
        if ($storagePids !== [] && !in_array($project->getPid(), $storagePids, true)) {
            throw new PageNotFoundException('Project not found in configured storage.', 1798854001);
        }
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

        $seoDesc = trim($project->getSeoDescription()) !== '' ? $project->getSeoDescription() : $project->getTeaser();
        $seoTitle = trim($project->getSeoTitle()) !== '' ? $project->getSeoTitle() : $project->getTitle();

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
                if (str_starts_with($pubUrl, '/')) {
                    $pubUrl = (string)$this->request->getUri()->withPath($pubUrl)->withQuery('')->withFragment('');
                }
                $jsonLd['image'] = $pubUrl;
            }
        }

        $this->view->assignMultiple([
            'data' => $data,
            'project' => $project,
            'prevProject' => $prev,
            'nextProject' => $next,
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDesc,
            'creativeWorkJsonLd' => StructuredDataEncoder::encode($jsonLd),
        ]);
        return $this->htmlResponse();
    }

  /**
     * @return array<string, mixed>
     */
    private function contentElementRow(): array
    {
        $contentObject = $this->request->getAttribute('currentContentObject');
        if (!$contentObject instanceof ContentObjectRenderer) {
            return [];
        }
        $fields = [
            'pages',
            'tx_asft_category',
            'tx_asft_item_limit',
            'tx_asft_show_filters',
            'header',
            'subheader',
            'bodytext',
            'tx_asft_link',
            'tx_asft_link_label',
            'uid',
            'CType',
        ];
        $row = [];
        foreach ($fields as $field) {
            $row[$field] = $contentObject->getData('field:' . $field);
        }
        return $row;
    }
}