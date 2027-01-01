<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\EventListener;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Package\Event\PackageInitializationEvent;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Impexp\Initialization\ImportContentOnPackageInitialization;

/**
 * Seeds the complete EN/DE/FR demo site (pages, containers, tx_asft_project records,
 * EXT:news articles, FAL images and multilingual site configuration with route enhancers)
 * on first activation of as_freelancer_theme when the page tree is empty.
 */
final readonly class PreSeedSiteLanguagesListener
{
    public function __construct(
        private SeedDemoCommand $seedDemoCommand,
        private ConnectionPool $connectionPool,
        private Registry $registry,
    ) {}

    #[AsEventListener(before: ImportContentOnPackageInitialization::class)]
    public function __invoke(PackageInitializationEvent $event): void
    {
        if ($event->getExtensionKey() !== 'as_freelancer_theme') {
            return;
        }
        $registryKey = 'as_freelancer_theme:Initialisation/dataImported';
        if ($this->registry->get('extensionDataImport', $registryKey)) {
            return;
        }
        $pageCount = (int)$this->connectionPool
            ->getConnectionForTable('pages')
            ->count('uid', 'pages', ['deleted' => 0]);
        if ($pageCount > 0) {
            return;
        }

        $exitCode = $this->seedDemoCommand->runSeed(new ArrayInput([]), new NullOutput());
        if ($exitCode === 0) {
            $this->registry->set('extensionDataImport', $registryKey, 1);
            $event->addStorageEntry(__CLASS__, ['seeded' => true]);
        }
    }
}
