<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Domain\Repository;

use AS\AsFreelancerTheme\Domain\Model\Project;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Project>
 */
class ProjectRepository extends Repository
{
    protected $defaultOrderings = [
        'sorting' => QueryInterface::ORDER_ASCENDING,
        'uid' => QueryInterface::ORDER_DESCENDING,
    ];

    /**
     * @param list<int> $storagePids
     * @return QueryResultInterface<int, Project>
     */
    public function findFiltered(array $storagePids = [], string $category = '', int $limit = 0): QueryResultInterface
    {
        $query = $this->createQuery();
        $settings = $query->getQuerySettings();
        if ($storagePids !== []) {
            $settings->setRespectStoragePage(true);
            $settings->setStoragePageIds($storagePids);
        } else {
            $settings->setRespectStoragePage(false);
        }
        if ($category !== '' && $category !== 'all') {
            $query->matching($query->equals('category', $category));
        }
        if ($limit > 0) {
            $query->setLimit($limit);
        }
        return $query->execute();
    }
}
