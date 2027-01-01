<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\DataProcessing;

use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Turns the FlexForm "items" textarea (one item per line, fields separated
 * by "|") into a structured array for Fluid:
 *
 *   Title | Text | Extra | Category
 *
 * "Extra" may itself contain a ";" separated list (tags / pricing features),
 * exposed as item.extraList. A 4th field "featured" (pricing) or any other
 * word (project category) is exposed as item.extra2 / item.category.
 * Also splits the hero "marquee" comma list into an array.
 *
 * Runs after FlexFormProcessor (see TypoScript lib.contentElement).
 */
final class ItemsProcessor implements DataProcessorInterface
{
    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $settings = $processedData['flex']['settings'] ?? [];
        if (!is_array($settings)) {
            return $processedData;
        }

        $items = [];
        foreach (preg_split('/\R/', (string)($settings['items'] ?? '')) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $extra = $parts[2] ?? '';
            $items[] = [
                'title' => $parts[0] ?? '',
                'text' => $parts[1] ?? '',
                'extra' => $extra,
                'extraList' => array_values(array_filter(array_map('trim', explode(';', $extra)))),
                'extra2' => $parts[3] ?? '',
                'category' => $parts[3] ?? '',
                'featured' => ($parts[3] ?? '') === 'featured',
            ];
        }
        $processedData['items'] = $items;

        // Distinct project categories, for the filter buttons (editor data,
        // not hardcoded UI text).
        $categories = [];
        foreach ($items as $item) {
            if ($item['category'] !== '' && $item['category'] !== 'featured') {
                $categories[$item['category']] = true;
            }
        }
        $processedData['itemCategories'] = array_keys($categories);

        $marquee = array_values(array_filter(array_map(
            'trim',
            explode(',', (string)($settings['marquee'] ?? ''))
        )));
        $processedData['marqueeItems'] = $marquee;

        return $processedData;
    }
}
