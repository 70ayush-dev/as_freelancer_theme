<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\EventListener;

use AS\AsFreelancerTheme\Demo\DemoImportCompletionService;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Package\Event\PackageInitializationEvent;
use TYPO3\CMS\Impexp\Initialization\ImportContentOnPackageInitialization;

/**
 * After impexp imports Initialisation/data.xml, run demo integrity completion (site config,
 * translation relinking, forms, elements page, editor ACL).
 */
final readonly class ProvisionDemoSiteAfterImportListener
{
    public function __construct(
        private DemoImportCompletionService $completionService,
    ) {}

    #[AsEventListener(after: ImportContentOnPackageInitialization::class)]
    public function __invoke(PackageInitializationEvent $event): void
    {
        if ($event->getExtensionKey() !== 'as_freelancer_theme') {
            return;
        }
        $this->completionService->runAfterPackageImport($event);
    }
}