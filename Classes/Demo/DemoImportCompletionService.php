<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Package\Event\PackageInitializationEvent;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Impexp\Utility\ImportExportUtility;

/**
 * Post-import integrity: retry empty content imports, dedupe demo roots, containers, elements page, editor ACL.
 */
final class DemoImportCompletionService
{
    private const IMPORT_REGISTRY = 'as_freelancer_theme:Initialisation/dataImported';

    private const IMPORT_RETRY_REGISTRY = 'as_freelancer_theme:Initialisation/importRetried';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Registry $registry,
        private readonly DemoSiteProvisioningService $provisioningService,
        private readonly DemoImportRelinkingService $relinkingService,
        private readonly DemoFormProvisioningService $formProvisioningService,
        private readonly DemoElementsPageService $elementsPageService,
        private readonly DemoErrorPageService $errorPageService,
        private readonly DemoEditorGroupService $editorGroupService,
        private readonly DemoContentLocalizationService $localizationService,
        private readonly DemoFalAssetProvisioningService $falAssetProvisioningService,
        private readonly DemoInlineItemLocalizationService $inlineItemLocalizationService,
        private readonly DemoNewsReferenceAlignService $newsReferenceAlignService,
    ) {}

    public function runAfterPackageImport(PackageInitializationEvent $event): void
    {
        if ($event->getExtensionKey() !== 'as_freelancer_theme') {
            return;
        }

        $this->ensureBackendUser();
        $this->removeDuplicateDemoRoots();
        $this->retryImportWhenContentMissing();

        $this->provisioningService->provisionFromImportedTree();
        $this->relinkingService->completeAfterImport();

        $rootUid = $this->provisioningService->findDemoRootPageUid();
        if ($rootUid <= 0) {
            return;
        }

        $errorUid = $this->errorPageService->ensureErrorPage($rootUid);
        $this->provisioningService->refreshErrorHandling($rootUid, $errorUid);

        $this->elementsPageService->ensureElementsPage($rootUid);
        $pageUids = $this->provisioningService->buildPageUidMap($rootUid);
        $privacyUid = (int)($pageUids['privacy'] ?? $pageUids['imprint'] ?? 0);
        $this->formProvisioningService->ensureAllStorageForms($privacyUid);
        $this->formProvisioningService->provisionAllContactFormPlugins($rootUid);
        $this->editorGroupService->ensureEditorGroup($rootUid);
        $this->localizationService->applyDemoContentTranslations($rootUid);
        $this->inlineItemLocalizationService->syncTranslatedInlineItems($rootUid);
        $this->newsReferenceAlignService->align($rootUid);
        $this->relinkingService->alignLocalizedProjectSlugs($rootUid);
        $this->falAssetProvisioningService->provisionDemoAssets($rootUid);
    }

    private function ensureBackendUser(): void
    {
        if (!($GLOBALS['BE_USER'] ?? null) instanceof CommandLineUserAuthentication) {
            Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        }
        $GLOBALS['BE_USER']->backendCheckLogin();
    }

    private function removeDuplicateDemoRoots(): void
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $roots = $qb
            ->select('uid')
            ->from('pages')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('sys_language_uid', 0),
                $qb->expr()->eq('is_siteroot', 1),
                $qb->expr()->eq('backend_layout', $qb->createNamedParameter('pagets__freelancer_home'))
            )
            ->orderBy('uid', 'ASC')
            ->executeQuery()
            ->fetchFirstColumn();

        if (count($roots) <= 1) {
            return;
        }

        $scores = [];
        foreach ($roots as $rootUid) {
            $scores[(int)$rootUid] = $this->countContentInTree((int)$rootUid);
        }
        arsort($scores);
        $keepUid = (int)array_key_first($scores);
        $conn = $this->connectionPool->getConnectionForTable('pages');
        foreach (array_keys($scores) as $candidate) {
            if ($candidate === $keepUid) {
                continue;
            }
            $this->deletePageSubtree((int)$candidate);
            $conn->update('pages', ['deleted' => 1], ['uid' => (int)$candidate]);
        }
        $this->registry->set('extensionDataImport', DemoSiteProvisioningService::REGISTRY_PROVISIONED, $keepUid);
    }

    private function retryImportWhenContentMissing(): void
    {
        $rootUid = $this->provisioningService->findDemoRootPageUid();
        if ($rootUid > 0 && $this->countContentInTree($rootUid) >= 10) {
            return;
        }
        if ($this->registry->get('extensionDataImport', self::IMPORT_RETRY_REGISTRY)) {
            return;
        }

        $xml = ExtensionManagementUtility::extPath('as_freelancer_theme', 'Initialisation/data.xml');
        if (!is_file($xml)) {
            return;
        }

        $this->registry->remove('extensionDataImport', self::IMPORT_REGISTRY);
        GeneralUtility::makeInstance(ImportExportUtility::class)->importT3DFile($xml, 0);
        $this->registry->set('extensionDataImport', self::IMPORT_REGISTRY, 1);
        $this->registry->set('extensionDataImport', self::IMPORT_RETRY_REGISTRY, 1);
    }

    private function countContentInTree(int $rootUid): int
    {
        $pageUids = $this->collectSubtreePageUids($rootUid);
        if ($pageUids === []) {
            return 0;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        return (int)$qb->count('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->in('pid', $pageUids)
        )->executeQuery()->fetchOne();
    }

    /**
     * @return list<int>
     */
    private function collectSubtreePageUids(int $rootUid): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select('uid', 'pid')->from('pages')->where($qb->expr()->eq('deleted', 0))->executeQuery()->fetchAllAssociative();
        $uids = [$rootUid];
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rows as $row) {
                $uid = (int)$row['uid'];
                if (in_array($uid, $uids, true)) {
                    continue;
                }
                if (in_array((int)$row['pid'], $uids, true)) {
                    $uids[] = $uid;
                    $changed = true;
                }
            }
        }
        return $uids;
    }

    private function deletePageSubtree(int $rootUid): void
    {
        $pageUids = $this->collectSubtreePageUids($rootUid);
        $tables = ['tt_content', 'tx_asft_item', 'tx_asft_project', 'pages'];
        foreach ($tables as $table) {
            $conn = $this->connectionPool->getConnectionForTable($table);
            if ($table === 'pages') {
                foreach ($pageUids as $uid) {
                    if ($uid !== $rootUid) {
                        $conn->update($table, ['deleted' => 1], ['uid' => $uid]);
                    }
                }
                continue;
            }
            $conn->update($table, ['deleted' => 1], ['pid' => $pageUids]);
        }
    }
}