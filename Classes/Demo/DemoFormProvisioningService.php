<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Form\Mvc\Persistence\FormPersistenceManagerInterface;

/**
 * Copies the theme contact form into file storage so editors can manage it in the Forms module.
 */
final class DemoFormProvisioningService
{
    public const STORAGE_IDENTIFIER = '1:/form_definitions/as-freelancer-contact.form.yaml';
    public const STORAGE_IDENTIFIER_DE = '1:/form_definitions/as-freelancer-contact-de.form.yaml';
    public const STORAGE_IDENTIFIER_FR = '1:/form_definitions/as-freelancer-contact-fr.form.yaml';
    public const FALLBACK_IDENTIFIER = 'EXT:as_freelancer_theme/Configuration/Form/contact.form.yaml';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly FormPersistenceManagerInterface $formPersistenceManager,
        private readonly ConfigurationManagerInterface $configurationManager,
    ) {}

    public function provisionContactForm(int $contactPageUid): void
    {
        $this->ensureAllStorageForms();
        $this->provisionAllContactFormPlugins($contactPageUid);
    }

    /**
     * After impexp import: copy form YAML to storage and wire every contact form plugin in the demo tree.
     */
    public function provisionAllContactFormPlugins(int $demoRootPageUid): void
    {
        $this->ensureAllStorageForms();
        $pageUids = $this->collectPageSubtreeUids($demoRootPageUid);
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'pi_flexform', 'sys_language_uid')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('CType', $qb->createNamedParameter('form_formframework')),
                $qb->expr()->in('pid', $pageUids ?: [0])
            )
            ->executeQuery()
            ->fetchAllAssociative();

        foreach ($rows as $row) {
            $lang = (int)$row['sys_language_uid'];
            $identifier = $this->persistenceIdentifierForLanguage($lang);
            $existing = (string)($row['pi_flexform'] ?? '');
            if ($existing !== '' && str_contains($existing, $identifier)) {
                continue;
            }
            if ($existing !== '' && !str_contains($existing, 'EXT:as_freelancer_theme/Configuration/Form/contact')
                && !str_contains($existing, 'as-freelancer-contact')) {
                continue;
            }
            $conn->update(
                'tt_content',
                ['pi_flexform' => $this->flexformForPersistenceIdentifier($identifier)],
                ['uid' => (int)$row['uid']]
            );
        }
    }

    public function ensureAllStorageForms(int $privacyPageUid = 0): string
    {
        $formSettings = $this->resolveFormSettings();
        $this->saveFormToStorage('Configuration/Form/contact.form.yaml', self::STORAGE_IDENTIFIER, $formSettings, $privacyPageUid);
        $this->saveFormToStorage('Configuration/Form/contact-de.form.yaml', self::STORAGE_IDENTIFIER_DE, $formSettings, $privacyPageUid);
        $this->saveFormToStorage('Configuration/Form/contact-fr.form.yaml', self::STORAGE_IDENTIFIER_FR, $formSettings, $privacyPageUid);
        return self::STORAGE_IDENTIFIER;
    }

    /**
     * @param array<string, mixed> $formSettings
     */
    private function saveFormToStorage(string $relativePath, string $storageIdentifier, array $formSettings, int $privacyPageUid = 0): void
    {
        $source = ExtensionManagementUtility::extPath('as_freelancer_theme', $relativePath);
        if (!is_file($source)) {
            return;
        }
        $definition = Yaml::parseFile($source);
        if (!is_array($definition)) {
            return;
        }
        if ($privacyPageUid > 0) {
            $definition['renderingOptions'] = is_array($definition['renderingOptions'] ?? null)
                ? $definition['renderingOptions']
                : [];
            $definition['renderingOptions']['privacyPageUid'] = $privacyPageUid;
        }
        if ($this->formPersistenceManager->isAllowedPersistenceIdentifier($storageIdentifier)) {
            try {
                $this->formPersistenceManager->save($storageIdentifier, $definition, $formSettings);
                return;
            } catch (\Throwable) {
                // fall through to direct storage write
            }
        }
        $this->writeYamlToDefaultStorage($storageIdentifier, Yaml::dump($definition, 4, 2));
    }

    private function writeYamlToDefaultStorage(string $storageIdentifier, string $yamlContent): void
    {
        $relative = ltrim(str_replace('1:/', '', $storageIdentifier), '/');
        $publicPath = Environment::getPublicPath() . '/fileadmin/' . $relative;
        $dir = dirname($publicPath);
        if (!is_dir($dir)) {
            GeneralUtility::mkdir_deep($dir);
        }
        file_put_contents($publicPath, $yamlContent);
    }

    /**
     * @return list<int>
     */
    private function collectPageSubtreeUids(int $rootUid): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $rows = $qb
            ->select('uid', 'pid')
            ->from('pages')
            ->where($qb->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();

        $uids = [$rootUid];
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($rows as $row) {
                $uid = (int)$row['uid'];
                if (in_array($uid, $uids, true)) {
                    continue;
                }
                if (in_array((int)$row['pid'], $uids, true)) {
                    $uids[] = $uid;
                    $changed = true;
                }
            }
        }

        return array_values(array_unique($uids));
    }

    private function flexformForPersistenceIdentifier(string $persistenceIdentifier): string
    {
        return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>'
            . '<T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
            . '<field index="settings.persistenceIdentifier"><value index="vDEF">'
            . htmlspecialchars($persistenceIdentifier, ENT_XML1)
            . '</value></field></language></sheet></data></T3FlexForms>';
    }

    public function persistenceIdentifierForLanguage(int $languageId): string
    {
        return match ($languageId) {
            1 => self::STORAGE_IDENTIFIER_DE,
            2 => self::STORAGE_IDENTIFIER_FR,
            default => self::STORAGE_IDENTIFIER,
        };
    }

    /** @deprecated use ensureAllStorageForms() */
    public function ensureStorageCopy(): string
    {
        return $this->ensureAllStorageForms();
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveFormSettings(): array
    {
        try {
            return $this->configurationManager->getConfiguration(
                ConfigurationManagerInterface::CONFIGURATION_TYPE_SETTINGS,
                'form',
            );
        } catch (\Throwable) {
            return ['persistenceManager' => ['allowedFileMounts' => ['140' => '1:/form_definitions/']]];
        }
    }
}