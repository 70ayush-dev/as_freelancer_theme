<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\Tca\TcaMigration;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class TcaMigrationTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'typo3/cms-fluid-styled-content',
        'typo3/cms-extbase',
        'typo3/cms-form',
        'typo3/cms-seo',
        'typo3/cms-impexp',
        'typo3/cms-backend',
    ];

    protected array $testExtensionsToLoad = [
        'container',
        'as_freelancer_theme',
        'news',
    ];

    #[Test]
    public function extensionTcaMigratesWithoutMessages(): void
    {
        $tables = ['tx_asft_item', 'tx_asft_project'];
        $migration = GeneralUtility::makeInstance(TcaMigration::class);
        foreach ($tables as $table) {
            $fragment = $GLOBALS['TCA'][$table] ?? null;
            self::assertIsArray($fragment, 'TCA missing for ' . $table);
            $result = $migration->migrate([$table => $fragment]);
            self::assertSame(
                [],
                $result->getMessages(),
                'TCA migration messages for ' . $table . ': ' . implode('; ', $result->getMessages())
            );
        }
    }
}