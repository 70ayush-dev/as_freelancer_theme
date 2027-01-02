<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Form\Finishers;

use TYPO3\CMS\Form\Domain\Finishers\ConfirmationFinisher;

/**
 * Does not claim success when SiteEmailFinisher skipped delivery (no recipient configured).
 */
final class SiteConfirmationFinisher extends ConfirmationFinisher
{
    protected $defaultOptions = [
        'templateName' => 'Confirmation',
        'message' => 'The form has been submitted.',
        'contentElementUid' => 0,
    ];

    protected function executeInternal(): string
    {
        if (!is_string($this->options['templateName'] ?? null) || $this->options['templateName'] === '') {
            $this->options['templateName'] = 'Confirmation';
        }
        $provider = $this->finisherContext->getFinisherVariableProvider();
        if ($provider->get('SiteEmail', 'asftContactMailSkipped')) {
            $this->options['message'] =
                'We could not deliver your message — the site owner has not configured a contact email yet. '
                . 'Please try again later or use the email address shown on this page.';
        }
        return parent::executeInternal();
    }
}