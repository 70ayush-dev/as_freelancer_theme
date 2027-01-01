<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Form\Finishers;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Form\Domain\Finishers\AbstractFinisher;

/**
 * Sends contact form submissions to the email configured in Site Settings
 * (freelancer.email). If no recipient email is configured, safely skips
 * sending instead of throwing an exception so fresh installs never crash.
 */
final class SiteEmailFinisher extends AbstractFinisher
{
    protected function executeInternal(): void
    {
        $request = $this->finisherContext->getRequest();
        $recipient = $this->resolveRecipientEmail($request);
        if ($recipient === '' || !GeneralUtility::validEmail($recipient)) {
            return;
        }

        $formValues = $this->finisherContext->getFormValues();
        $subject = (string)($this->parseOption('subject') ?: 'New project enquiry');
        $senderAddress = (string)($this->parseOption('senderAddress') ?: $recipient);
        if (!GeneralUtility::validEmail($senderAddress)) {
            $senderAddress = $recipient;
        }
        $senderName = (string)($this->parseOption('senderName') ?: 'Website Contact Form');

        $lines = [];
        foreach ($formValues as $key => $value) {
            if (is_scalar($value)) {
                $lines[] = ucfirst((string)$key) . ': ' . trim((string)$value);
            }
        }

        $mail = GeneralUtility::makeInstance(MailMessage::class);
        $mail
            ->from(new Address($senderAddress, $senderName))
            ->to(new Address($recipient))
            ->subject($subject)
            ->text(implode("\n", $lines));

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
}
