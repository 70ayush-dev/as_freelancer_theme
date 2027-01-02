<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Tests\Unit\Form\Finishers;

use AS\AsFreelancerTheme\Form\Finishers\SiteEmailFinisher;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteSettings;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Request as ExtbaseRequest;
use TYPO3\CMS\Form\Domain\Finishers\FinisherContext;
use TYPO3\CMS\Form\Domain\Runtime\FormRuntime;
use TYPO3\CMS\Form\Domain\Runtime\FormState;
use TYPO3\CMS\Form\Service\TranslationService;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

final class SiteEmailFinisherTest extends UnitTestCase
{
    protected function tearDown(): void
    {
        GeneralUtility::purgeInstances();
        parent::tearDown();
    }

    #[Test]
    public function skipsSendingWhenRecipientIsMissingOrInvalid(): void
    {
        $mailer = new RecordingMailer();
        GeneralUtility::addInstance(MailerInterface::class, $mailer);

        $site = $this->createSiteWithEmail('');
        $this->invokeFinisher(
            $this->createRequestWithSite($site),
            ['email' => 'visitor@example.com'],
            ['recipientAddress' => 'invalid']
        );

        $request = $this->createMock(ExtbaseRequest::class);
        $request->method('getAttribute')->willReturn(null);
        $this->invokeFinisher($request, ['email' => 'visitor@example.com'], []);

        self::assertSame(0, $mailer->sentCount);
    }

    #[Test]
    public function sendsToSiteSettingsEmail(): void
    {
        $mailer = new RecordingMailer();
        GeneralUtility::addInstance(MailerInterface::class, $mailer);

        $site = $this->createSiteWithEmail('hello@studio.example');
        $this->invokeFinisher(
            $this->createRequestWithSite($site),
            ['name' => 'Jordan', 'email' => 'visitor@example.com'],
            ['subject' => 'Lead', 'senderAddress' => 'hello@studio.example']
        );

        self::assertSame(1, $mailer->sentCount);
        self::assertSame('hello@studio.example', $mailer->lastRecipient);
    }

    #[Test]
    public function usesFinisherFallbackRecipient(): void
    {
        $mailer = new RecordingMailer();
        GeneralUtility::addInstance(MailerInterface::class, $mailer);

        $request = $this->createMock(ExtbaseRequest::class);
        $request->method('getAttribute')->willReturn(null);
        $this->invokeFinisher(
            $request,
            ['email' => 'visitor@example.com'],
            ['recipientAddress' => 'fallback@example.com', 'senderAddress' => 'fallback@example.com']
        );

        self::assertSame(1, $mailer->sentCount);
        self::assertSame('fallback@example.com', $mailer->lastRecipient);
    }

    private function createSiteWithEmail(string $email): Site
    {
        $settingsTree = $email === '' ? [] : ['freelancer' => ['email' => $email]];
        $settings = SiteSettings::createFromSettingsTree($settingsTree);
        $site = $this->createMock(Site::class);
        $site->method('getSettings')->willReturn($settings);
        return $site;
    }

    private function createRequestWithSite(Site $site): ExtbaseRequest
    {
        $request = $this->createMock(ExtbaseRequest::class);
        $request->method('getAttribute')->willReturnCallback(
            static fn (string $name) => $name === 'site' ? $site : null
        );
        return $request;
    }

    private function invokeFinisher(ExtbaseRequest $request, array $formValues, array $options): void
    {
        $formState = $this->createMock(FormState::class);
        $formState->method('getFormValues')->willReturn($formValues);
        $formRuntime = $this->createMock(FormRuntime::class);
        $formRuntime->method('getFormState')->willReturn($formState);

        $context = new FinisherContext($formRuntime, $request);

        $view = $this->createMock(\TYPO3\CMS\Core\View\ViewInterface::class);
        $view->method('render')->willReturn('<p>Test</p>');
        $viewFactory = $this->createMock(\TYPO3\CMS\Core\View\ViewFactoryInterface::class);
        $viewFactory->method('create')->willReturn($view);
        GeneralUtility::addInstance(\TYPO3\CMS\Core\View\ViewFactoryInterface::class, $viewFactory);

        $finisher = $this->createFinisher();
        $finisher->setOptions($options);

        $contextProperty = new \ReflectionProperty(SiteEmailFinisher::class, 'finisherContext');
        $contextProperty->setValue($finisher, $context);

        $method = new \ReflectionMethod(SiteEmailFinisher::class, 'executeInternal');
        $method->invoke($finisher);
    }

    private function createFinisher(): SiteEmailFinisher
    {
        $finisher = GeneralUtility::makeInstance(SiteEmailFinisher::class);

        $translationService = $this->createMock(TranslationService::class);
        $translationService->method('translateFinisherOption')->willReturnArgument(3);
        $finisher->injectTranslationService($translationService);

        $view = $this->createMock(\TYPO3\CMS\Core\View\ViewInterface::class);
        $view->method('render')->willReturn('<p>Test</p>');
        $viewFactory = $this->createMock(\TYPO3\CMS\Core\View\ViewFactoryInterface::class);
        $viewFactory->method('create')->willReturn($view);
        $finisher->injectViewFactory($viewFactory);

        return $finisher;
    }
}

final class RecordingMailer implements MailerInterface
{
    public int $sentCount = 0;
    public string $lastRecipient = '';

    public function send(RawMessage $message, ?Envelope $envelope = null): void
    {
        $this->sentCount++;
        if ($message instanceof MailMessage) {
            $to = $message->getTo();
            $this->lastRecipient = $to !== [] ? $to[0]->getAddress() : '';
        }
    }

    public function getSentMessage(): ?SentMessage
    {
        return null;
    }

    public function getTransport(): TransportInterface
    {
        throw new \RuntimeException('Not used in test');
    }

    public function getRealTransport(): TransportInterface
    {
        throw new \RuntimeException('Not used in test');
    }
}