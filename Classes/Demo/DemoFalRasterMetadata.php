<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Index\Indexer;
use TYPO3\CMS\Core\Resource\Index\MetaDataRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Functional-test and CLI imports may skip FAL metadata extraction; gallery rendering needs width/height.
 */
final class DemoFalRasterMetadata
{
    public static function ensureFromDiskFile(File $file, string $absoluteSourcePath): void
    {
        if ($file->hasProperty('width') && (int)$file->getProperty('width') > 0) {
            return;
        }
        $indexer = GeneralUtility::makeInstance(Indexer::class, $file->getStorage());
        try {
            $indexer->updateIndexEntry($file, true);
        } catch (\Throwable) {
            // continue with explicit metadata
        }
        if ($file->hasProperty('width') && (int)$file->getProperty('width') > 0) {
            return;
        }
        $size = is_file($absoluteSourcePath) ? @getimagesize($absoluteSourcePath) : false;
        if (!\is_array($size)) {
            return;
        }
        $repository = GeneralUtility::makeInstance(MetaDataRepository::class);
        $record = $repository->findByFileUid($file->getUid());
        $dimensions = [
            'width' => (int)$size[0],
            'height' => (int)$size[1],
        ];
        if ($record === []) {
            $repository->createMetaDataRecord($file->getUid(), $dimensions);
            return;
        }
        if ((int)($record['width'] ?? 0) <= 0) {
            $repository->update($file->getUid(), $dimensions, $record);
        }
    }
}