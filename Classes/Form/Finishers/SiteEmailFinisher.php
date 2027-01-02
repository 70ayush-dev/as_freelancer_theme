<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Form\Finishers;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Form\Domain\Finishers\AbstractFinisher;

/**
 * Sends contact form submissions to the email configured in Site Settings
 * (freelancer.email). If no recipient email is configured, safely skips
 * sending instead of throwing an exception so fresh installs never crash.
 */
final class SiteEmailFinisher extends AbstractFinisher
{
    private ?ViewFactoryInterface $viewFactory = null;

    public function injectViewFactory(ViewFactoryInterface $viewFactory): void
    {
        $this->viewFactory = $viewFactory;
    }

    protected function executeInternal(): void
    {
        $request = $this->finisherContext->getRequest();
        $recipient = $this->resolveRecipientEmail($request);
        if ($recipient === '' || !GeneralUtility::validEmail($recipient)) {
            $this->finisherContext->getFinisherVariableProvider()->add(
                'SiteEmail',
                'asftContactMailSkipped',
                true
            );
            return;
        }

        $formValues = $this->finisherContext->getFormValues();
        $subject = (string)($this->parseOption('subject') ?: 'New project enquiry');
        $senderAddress = (string)($this->parseOption('senderAddress') ?: $recipient);
        if (!GeneralUtility::validEmail($senderAddress)) {
            $senderAddress = $recipient;
        }
        $senderName = (string)($this->parseOption('senderName') ?: 'Website Contact Form');

        $fields = [];
        $lines = [];
        foreach ($formValues as $key => $value) {
            $keyStr = (string)$key;
            if (!is_scalar($value) || $keyStr === 'website-hp' || $keyStr === 'gdpr-consent' || preg_match('/^[A-Za-z0-9]{16,}$/', $keyStr)) {
                continue;
            }
            $valStr = trim((string)$value);
            if ($valStr === '') {
                continue;
            }
            $label = ucwords(str_replace(['-', '_'], ' ', $keyStr));
            $fields[$label] = $valStr;
            $lines[] = $label . ': ' . $valStr;
        }

        $mail = GeneralUtility::makeInstance(MailMessage::class);
        $mail
            ->from(new Address($senderAddress, $senderName))
            ->to(new Address($recipient))
            ->subject($subject)
            ->text(implode("\n", $lines))
            ->html($this->buildHtmlBody($request, $subject, $fields));

        $visitorEmail = trim((string)($formValues['email'] ?? ''));
        if ($visitorEmail !== '' && GeneralUtility::validEmail($visitorEmail)) {
            $mail->replyTo(new Address($visitorEmail, trim((string)($formValues['name'] ?? ''))));
        }

        GeneralUtility::makeInstance(MailerInterface::class)->send($mail);
    }

    private function resolveRecipientEmail(ServerRequestInterface $request): string
    {
        $site = $request->getAttribute('site');
        if ($site instanceof Site) {
            $email = trim((string)$site->getSettings()->get('freelancer.email', ''));
            if ($email !== '') {
                return $email;
            }
        }
        return trim((string)($this->parseOption('recipientAddress') ?: ''));
    }

    /**
     * @param array<string, string> $fields
     */
    private function buildHtmlBody(ServerRequestInterface $request, string $subject, array $fields): string
    {
        $colors = [
            'bg' => '#f6f2ea',
            'surface' => '#fffdf8',
            'ink' => '#16131f',
            'muted' => '#655f73',
            'line' => '#e5ddcf',
            'lime' => '#c8f169',
        ];
        $site = $request->getAttribute('site');
        if ($site instanceof Site) {
            $settings = $site->getSettings();
            foreach (array_keys($colors) as $key) {
                $val = trim((string)$settings->get('freelancer.colors.' . $key, ''));
                if ($val !== '') {
                    $colors[$key] = $val;
                }
            }
        }

        try {
            $viewFactory = $this->viewFactory ?? GeneralUtility::makeInstance(ViewFactoryInterface::class);
            $view = $viewFactory->create(new ViewFactoryData(
                templatePathAndFilename: GeneralUtility::getFileAbsFileName('EXT:as_freelancer_theme/Resources/Private/Templates/Email/ContactInquiry.html'),
                request: $request,
            ));
            $view->assignMultiple([
                'subject' => $subject,
                'fields' => $fields,
                'colors' => $colors,
            ]);

            return (string)$view->render();
        } catch (\Throwable) {
            return '<p>' . htmlspecialchars($subject, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</p>';
        }
    }
}
