<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\EventListener;

use AS\AsFreelancerTheme\Demo\DemoSiteProvisioningService;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Package\Event\PackageInitializationEvent;
use TYPO3\CMS\Impexp\Initialization\ImportContentOnPackageInitialization;

/**
 * After impexp imports Initialisation/data.xml, wire site configuration and remap hardcoded demo UIDs.
 */
final readonly class ProvisionDemoSiteAfterImportListener
{
    public function __construct(
        private DemoSiteProvisioningService $provisioningService,
    ) {}

    #[AsEventListener(after: ImportContentOnPackageInitialization::class)]
    public function __invoke(PackageInitializationEvent $event): void
    {
        if ($event->getExtensionKey() !== 'as_freelancer_theme') {
            return;
        }
        $this->provisioningService->provisionFromImportedTree();
    }
}