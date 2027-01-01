<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\DataProcessing;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\HiddenRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\StartTimeRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\EndTimeRestriction;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Container elements (asft_section / asft_grid2 / asft_grid3) without any
 * extra extension, using only TYPO3 core mechanisms:
 *
 * - Children are regular tt_content records on the same page, linked to the
 *   container via tx_asft_container_parent + tx_asft_container_column
 *   (1/2/3) and edited in the backend as inline (IRRE) relations inside the
 *   container element (see Configuration/TCA/Overrides/tt_content.php).
 * - This processor loads the visible children, groups them by column and
 *   hands them to Fluid as {columns.1}, {columns.2}, {columns.3}; the
 *   template renders each child through its own tt_content.<CType>
 *   TypoScript object, so every core/custom element works inside a grid.
 * - Children use colPos 201/202/203 and are excluded from the page content
 *   query (tx_asft_container_parent = 0), so they never render twice.
 *
 * For a richer backend page-module experience (drag & drop nesting) install
 * b13/container instead — it is suggested in composer.json, not required.
 */
final class ContainerProcessor implements DataProcessorInterface
{
    private const CONTAINER_TYPES = ['asft_section', 'asft_grid2', 'asft_grid3'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Context $context,
    ) {}

    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $data = $cObj->data;
        if (!in_array($data['CType'] ?? '', self::CONTAINER_TYPES, true)) {
            return $processedData;
        }
        $parentUid = (int)($data['_LOCALIZED_UID'] ?? $data['uid'] ?? 0);
        if ($parentUid <= 0) {
            $processedData['columns'] = [1 => [], 2 => [], 3 => []];
            return $processedData;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
            ->add(new HiddenRestriction())
            ->add(new StartTimeRestriction())
            ->add(new EndTimeRestriction());

        $languageId = (int)$this->context->getPropertyFromAspect('language', 'id', 0);
        $rows = $queryBuilder
            ->select('*')
            ->from('tt_content')
            ->where(
                $queryBuilder->expr()->eq(
                    'tx_asft_container_parent',
                    $queryBuilder->createNamedParameter($parentUid, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->in(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter([0, $languageId], Connection::PARAM_INT_ARRAY)
                )
            )
            ->orderBy('tx_asft_container_column', 'ASC')
            ->addOrderBy('sorting', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        $columns = [1 => [], 2 => [], 3 => []];
        foreach ($rows as $row) {
            $column = max(1, min(3, (int)($row['tx_asft_container_column'] ?? 1)));
            $columns[$column][] = $row;
        }
        $processedData['columns'] = $columns;

        return $processedData;
    }
}
