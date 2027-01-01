<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Form\Mvc\Persistence\FormPersistenceManagerInterface;

/**
 * Copies the theme contact form into file storage so editors can manage it in the Forms module.
 */
final class DemoFormProvisioningService
{
    public const STORAGE_IDENTIFIER = '1:/form_definitions/as-freelancer-contact.form.yaml';
    public const FALLBACK_IDENTIFIER = 'EXT:as_freelancer_theme/Configuration/Form/contact.form.yaml';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly FormPersistenceManagerInterface $formPersistenceManager,
        private readonly ConfigurationManagerInterface $configurationManager,
    ) {}

    public function provisionContactForm(int $contactPageUid): void
    {
        $persistenceIdentifier = $this->ensureStorageCopy();
        $this->pointContactPlugin($contactPageUid, $persistenceIdentifier);
    }

    public function ensureStorageCopy(): string
    {
        if ($this->formPersistenceManager->isAllowedPersistenceIdentifier(self::STORAGE_IDENTIFIER)) {
            try {
                $this->formPersistenceManager->load(self::STORAGE_IDENTIFIER);
                return self::STORAGE_IDENTIFIER;
            } catch (\Throwable) {
                // fall through to copy
            }
        }
        $source = ExtensionManagementUtility::extPath('as_freelancer_theme', 'Configuration/Form/contact.form.yaml');
        if (!$this->formPersistenceManager->isAllowedPersistenceIdentifier(self::STORAGE_IDENTIFIER)) {
            return self::FALLBACK_IDENTIFIER;
        }
        $definition = Yaml::parseFile($source);
        if (!is_array($definition)) {
            return self::FALLBACK_IDENTIFIER;
        }
        $formSettings = $this->configurationManager->getConfiguration(
            ConfigurationManagerInterface::CONFIGURATION_TYPE_SETTINGS,
            'form',
        );
        $this->formPersistenceManager->save(self::STORAGE_IDENTIFIER, $definition, $formSettings);

        return self::STORAGE_IDENTIFIER;
    }

    private function pointContactPlugin(int $contactPageUid, string $persistenceIdentifier): void
    {
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $rows = $conn->select(
            ['uid', 'pi_flexform'],
            'tt_content',
            ['pid' => $contactPageUid, 'CType' => 'form_formframework', 'deleted' => 0]
        )->fetchAllAssociative();
        $flexXml = '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>'
            . '<T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
            . '<field index="settings.persistenceIdentifier"><value index="vDEF">'
            . htmlspecialchars($persistenceIdentifier, ENT_XML1)
            . '</value></field></language></sheet></data></T3FlexForms>';
        foreach ($rows as $row) {
            if (str_contains((string)($row['pi_flexform'] ?? ''), $persistenceIdentifier)) {
                continue;
            }
            $conn->update('tt_content', ['pi_flexform' => $flexXml], ['uid' => (int)$row['uid']]);
        }
    }
}