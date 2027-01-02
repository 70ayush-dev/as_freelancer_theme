<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Q25: Track TYPO3 extension scanner findings; update Tests/Fixtures/extension-scanner-findings.json when intentionally changed.
 */
final class ExtensionScannerRegressionTest extends FunctionalTestCase
{
    #[Test]
    public function extensionScannerFindingsMatchBaseline(): void
    {
        $root = dirname(__DIR__, 2);
        $baselinePath = dirname(__DIR__) . '/Fixtures/extension-scanner-findings.json';
        self::assertFileExists($baselinePath);

        $process = new \Symfony\Component\Process\Process(
            ['php', $root . '/Build/bin/extension-scanner-report.php'],
            $root
        );
        $process->run();
        $output = $process->getOutput();
        self::assertNotSame('', trim($output), $process->getErrorOutput());

        $actual = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        $expected = json_decode((string)file_get_contents($baselinePath), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame($expected['count'] ?? null, $actual['count'] ?? null, 'finding count drifted');
        self::assertSame($expected['findings'] ?? [], $actual['findings'] ?? [], 'extension scanner findings differ from Tests/Fixtures/extension-scanner-findings.json');
    }
}