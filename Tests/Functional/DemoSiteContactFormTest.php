<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Functional;

use AS\AsFreelancerTheme\Command\SeedDemoCommand;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * QA #36: Contact form is present and accepts submission in the demo site.
 */
final class DemoSiteContactFormTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'typo3/cms-fluid-styled-content',
        'typo3/cms-extbase',
        'typo3/cms-form',
        'typo3/cms-impexp',
        'typo3/cms-seo',
        'typo3/cms-backend',
    ];

    protected array $testExtensionsToLoad = [
        'container',
        'as_freelancer_theme',
        'news',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        (new CommandTester(GeneralUtility::makeInstance(SeedDemoCommand::class)))->execute([]);
        GeneralUtility::makeInstance(CacheManager::class)->flushCachesInGroup('system');
    }

    #[Test]
    public function contactPageRendersFreelancerForm(): void
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('/contact'));
        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('name="tx_form_formframework[asft-contact-', $body);
        self::assertMatchesRegularExpression('/name="[^"]+\[name\]"/', $body);
        self::assertStringContainsString('[gdpr-consent]', $body);
        self::assertMatchesRegularExpression('#id="[^"]+-gdpr-consent"[^>]*type="checkbox"#', $body);
    }
}