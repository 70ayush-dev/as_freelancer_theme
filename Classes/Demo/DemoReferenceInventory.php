<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Expected demo sections and inline item counts/titles from Initialisation/demo-content.json (reference parity).
 */
final class DemoReferenceInventory
{
    /**
     * @return list<array{pageKey: string, cType: string, ordinal: int, itemCount: int, firstTitle: string, lastTitle: string}>
     */
    public static function inlineSections(): array
    {
        $spec = self::loadSpec();
        $sections = [];
        foreach ($spec['pages'] ?? [] as $pageDef) {
            $pageKey = (string)($pageDef['key'] ?? '');
            if ($pageKey === '' || in_array($pageKey, ['imprint', 'privacy', 'elements'], true)) {
                continue;
            }
            $ctypeCounters = [];
            foreach ((array)($pageDef['elements'] ?? []) as $elementDef) {
                $cType = (string)($elementDef['CType'] ?? '');
                $items = $elementDef['items'] ?? null;
                if ($cType === '' || !is_array($items) || $items === []) {
                    continue;
                }
                $ordinal = $ctypeCounters[$cType] ?? 0;
                $ctypeCounters[$cType] = $ordinal + 1;
                $titles = self::itemTitles($items);
                $sections[] = [
                    'pageKey' => $pageKey,
                    'cType' => $cType,
                    'ordinal' => $ordinal,
                    'itemCount' => count($items),
                    'firstTitle' => $titles[0] ?? '',
                    'lastTitle' => $titles[count($titles) - 1] ?? '',
                ];
            }
        }
        return $sections;
    }

    /**
     * @return array{pages?: list<array<string, mixed>>}
     */
    public static function loadSpec(): array
    {
        $path = ExtensionManagementUtility::extPath('as_freelancer_theme', 'Initialisation/demo-content.json');
        if (!is_file($path)) {
            return [];
        }
        /** @var array{pages?: list<array<string, mixed>>} $spec */
        $spec = json_decode((string)file_get_contents($path), true);
        return is_array($spec) ? $spec : [];
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<string>
     */
    private static function itemTitles(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            $title = trim((string)($item['title'] ?? ''));
            if ($title === '' && isset($item['bodytext'])) {
                $plain = trim(strip_tags((string)$item['bodytext']));
                $title = $plain !== '' ? mb_substr($plain, 0, 48) : '';
            }
            $out[] = $title;
        }
        return $out;
    }
}