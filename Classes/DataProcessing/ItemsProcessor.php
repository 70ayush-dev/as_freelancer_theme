<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\DataProcessing;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Loads Camino-style inline child records (tx_asft_item) for theme content elements,
 * resolves FAL images, splits tags/features/marquee/rotating words, and builds
 * distinct category filter lists for Projects.
 *
 * Cheap legacy fallback: if no inline tx_asft_item rows exist on a record but a
 * v0.2.0 FlexForm settings.items pipe-separated textarea is present, it parses that.
 */
final class ItemsProcessor implements DataProcessorInterface
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Context $context,
        private readonly FileRepository $fileRepository,
    ) {}

    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $record = $processedData['data'] ?? [];
        $uid = (int)($record['_LOCALIZED_UID'] ?? $record['uid'] ?? 0);
        $cType = (string)($record['CType'] ?? '');
        $languageId = (int)$this->context->getPropertyFromAspect('language', 'id', 0);

        $storagePids = GeneralUtility::intExplode(',', (string)($record['pages'] ?? ''), true);
        if ($cType === 'asft_projects' && $storagePids !== []) {
            $items = $this->fetchProjectRecords($storagePids, $languageId, (int)($record['tx_asft_item_limit'] ?? 0));
        } else {
            $items = $uid > 0 ? $this->fetchInlineItems($uid, $languageId) : [];
        }

        // Cheap legacy fallback for v0.2.0 FlexForm pipe-separated items
        if ($items === []) {
            $flex = $processedData['flex'] ?? [];
            $settings = is_array($flex['settings'] ?? null) ? $flex['settings'] : [];
            $rawItems = trim((string)($settings['items'] ?? ''));
            if ($rawItems !== '') {
                $items = $this->parseLegacyItems($rawItems);
            }
        }

        // Apply optional item limit (e.g. 4 recent projects on Home)
        $limit = (int)($record['tx_asft_item_limit'] ?? 0);
        if ($limit > 0 && count($items) > $limit) {
            $items = array_slice($items, 0, $limit);
        }

        // Collect unique categories for portfolio filters
        $categories = [];
        foreach ($items as $item) {
            $cat = $item['category'] ?? '';
            if ($cat !== '' && !isset($categories[$cat])) {
                $categories[$cat] = ($item['categoryLabel'] ?? '') !== '' ? $item['categoryLabel'] : ucfirst($cat);
            }
        }
        if ($categories !== []) {
            $categories = $this->orderPortfolioCategories($categories);
        }

        // Rotating headline words for Hero
        $rawRotating = trim((string)($record['tx_asft_rotating_words'] ?? ''));
        $rotatingWords = $rawRotating !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $rawRotating))))
            : [];

        // Marquee items for Hero (fallback to legacy FlexForm marquee)
        $rawMarquee = trim((string)($record['tx_asft_marquee'] ?? ''));
        if ($rawMarquee === '') {
            $flex = $processedData['flex'] ?? [];
            $rawMarquee = trim((string)($flex['settings']['marquee'] ?? ''));
        }
        $marquee = $rawMarquee !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $rawMarquee))))
            : [];

        $processedData['items'] = $items;
        $processedData['categories'] = $categories;
        $processedData['rotatingWords'] = $rotatingWords;
        $processedData['rotatingWordsJson'] = json_encode($rotatingWords, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $processedData['marquee'] = $marquee;

        // Expose FAQ JSON-LD safely when CType is asft_faq
        if ($cType === 'asft_faq' && $items !== []) {
            $faqEntities = [];
            foreach ($items as $item) {
                if (($item['title'] ?? '') !== '' && ($item['bodytext'] ?? '') !== '') {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => $item['title'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $item['bodytext'],
                        ],
                    ];
                }
            }
            if ($faqEntities !== []) {
                $processedData['faqSchemaJson'] = json_encode([
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqEntities,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            }
        }

        return $processedData;
    }

    /**
     * @return list<array<string, mixed>>
     */
    /**
     * @param list<int> $storagePids
     * @return list<array<string, mixed>>
     */
    private function fetchProjectRecords(array $storagePids, int $languageId, int $limit): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_project');
        $qb->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class));
        $qb->select('*')
            ->from('tx_asft_project')
            ->where(
                $qb->expr()->in('pid', $qb->createNamedParameter($storagePids, Connection::PARAM_INT_ARRAY)),
                $qb->expr()->in(
                    'sys_language_uid',
                    $qb->createNamedParameter([0, $languageId], Connection::PARAM_INT_ARRAY)
                )
            )
            ->orderBy('sorting', 'ASC')
            ->addOrderBy('uid', 'DESC');
        if ($limit > 0) {
            $qb->setMaxResults($limit);
        }
        $rows = $qb->executeQuery()->fetchAllAssociative();
        if ($languageId > 0 && $rows === []) {
            return $this->fetchProjectRecords($storagePids, 0, $limit);
        }

        $items = [];
        foreach ($rows as $idx => $row) {
            if ($languageId > 0 && (int)$row['sys_language_uid'] !== $languageId) {
                continue;
            }
            $projUid = (int)$row['uid'];
            $files = (int)($row['main_image'] ?? 0) > 0
                ? $this->fileRepository->findByRelation('tx_asft_project', 'main_image', $projUid)
                : [];
            $slug = trim((string)($row['slug'] ?? ''));
            $items[] = [
                'uid' => $projUid,
                'index' => $idx + 1,
                'indexPadded' => str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT),
                'title' => trim((string)($row['title'] ?? '')),
                'subtitle' => trim((string)($row['teaser'] ?? '')),
                'bodytext' => trim((string)($row['teaser'] ?? '')),
                'lines' => [],
                'tags' => [],
                'category' => trim((string)($row['category'] ?? '')),
                'categoryLabel' => trim((string)($row['category'] ?? '')),
                'featured' => (bool)($row['featured'] ?? false),
                'link' => $slug !== '' ? '/portfolio/' . ltrim($slug, '/') : '',
                'linkLabel' => '',
                'image' => $files[0] ?? null,
                'countNumber' => null,
                'countSuffix' => '',
            ];
        }
        return $items;
    }

    private function fetchInlineItems(int $parentUid, int $languageId): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_asft_item');
        $qb->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class));
        $rows = $qb
            ->select('*')
            ->from('tx_asft_item')
            ->where(
                $qb->expr()->eq('uid_foreign', $qb->createNamedParameter($parentUid, Connection::PARAM_INT)),
                $qb->expr()->eq('tablename', $qb->createNamedParameter('tt_content')),
                $qb->expr()->eq('fieldname', $qb->createNamedParameter('tx_asft_items')),
                $qb->expr()->in(
                    'sys_language_uid',
                    $qb->createNamedParameter([0, $languageId], Connection::PARAM_INT_ARRAY)
                )
            )
            ->orderBy('sorting', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();
        if ($languageId > 0) {
            $rows = array_values(array_filter(
                $rows,
                static fn(array $row): bool => (int)($row['sys_language_uid'] ?? 0) === $languageId
            ));
        }
        if ($rows === [] && $languageId > 0) {
            return $this->fetchInlineItems($parentUid, 0);
        }

        if ($rows === []) {
            return [];
        }

        $items = [];
        foreach ($rows as $idx => $row) {
            $itemUid = (int)$row['uid'];
            $files = (int)($row['image'] ?? 0) > 0
                ? $this->fileRepository->findByRelation('tx_asft_item', 'image', $itemUid)
                : [];
            $tags = array_values(array_filter(array_map('trim', explode(',', (string)($row['tags'] ?? '')))));
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string)($row['bodytext'] ?? '')) ?: [])));
            $title = trim((string)($row['title'] ?? ''));

            // Parse numeric value + suffix for count-up stats (e.g. "120+", "8 yrs", "98%")
            $countNumber = null;
            $countSuffix = '';
            if (preg_match('/^(\d+)(.*)$/', $title, $m)) {
                $countNumber = (int)$m[1];
                $countSuffix = $m[2];
            }

            $items[] = [
                'uid' => $itemUid,
                'index' => $idx + 1,
                'indexPadded' => str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT),
                'title' => $title,
                'subtitle' => trim((string)($row['subtitle'] ?? '')),
                'bodytext' => trim((string)($row['bodytext'] ?? '')),
                'lines' => $lines,
                'tags' => $tags,
                'badge' => trim((string)($row['tags'] ?? '')),
                'category' => trim((string)($row['category'] ?? '')),
                'categoryLabel' => trim((string)($row['category_label'] ?? '')),
                'featured' => (bool)($row['featured'] ?? false),
                'link' => trim((string)($row['link'] ?? '')),
                'linkLabel' => trim((string)($row['link_label'] ?? '')),
                'image' => $files[0] ?? null,
                'countNumber' => $countNumber,
                'countSuffix' => $countSuffix,
            ];
        }

        return $items;
    }

    /**
     * Legacy v0.2.0 pipe-separated fallback: "Title | Text | Extra | Category"
     *
     * @return list<array<string, mixed>>
     */
    private function parseLegacyItems(string $raw): array
    {
        $items = [];
        $lines = preg_split('/\r?\n/', $raw) ?: [];
        $idx = 0;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $idx++;
            $parts = array_map('trim', explode('|', $line));
            $title = $parts[0] ?? '';
            $text = $parts[1] ?? '';
            $extra = $parts[2] ?? '';
            $cat = $parts[3] ?? '';
            $extraList = $extra !== '' ? array_values(array_filter(array_map('trim', explode(';', $extra)))) : [];

            $countNumber = null;
            $countSuffix = '';
            if (preg_match('/^(\d+)(.*)$/', $title, $m)) {
                $countNumber = (int)$m[1];
                $countSuffix = $m[2];
            }

            $items[] = [
                'uid' => 0,
                'index' => $idx,
                'indexPadded' => str_pad((string)$idx, 2, '0', STR_PAD_LEFT),
                'title' => $title,
                'subtitle' => $text,
                'bodytext' => $text,
                'lines' => $extraList,
                'tags' => $extraList,
                'badge' => $cat === 'featured' ? 'Most popular' : '',
                'category' => $cat !== 'featured' ? $cat : '',
                'categoryLabel' => $cat !== 'featured' ? ucfirst($cat) : '',
                'featured' => strtolower($cat) === 'featured',
                'link' => '',
                'linkLabel' => '',
                'image' => null,
                'countNumber' => $countNumber,
                'countSuffix' => $countSuffix,
            ];
        }
        return $items;
    }

    /**
     * Reference filter order: All (added in template), Websites, Branding, E-commerce.
     *
     * @param array<string, string> $categories
     * @return array<string, string>
     */
    private function orderPortfolioCategories(array $categories): array
    {
        $preferred = ['web', 'websites', 'brand', 'branding', 'shop', 'ecommerce', 'e-commerce'];
        $ordered = [];
        foreach ($preferred as $key) {
            if (isset($categories[$key])) {
                $ordered[$key] = $categories[$key];
            }
        }
        foreach ($categories as $key => $label) {
            if (!isset($ordered[$key])) {
                $ordered[$key] = $label;
            }
        }
        return $ordered;
    }
}
