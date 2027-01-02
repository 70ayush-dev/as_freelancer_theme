<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Patches demo copy on translated pages (home hero, contact intro, about/services/pricing body) after import relinking.
 */
final class DemoContentLocalizationService
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly DemoSiteProvisioningService $provisioningService,
        private readonly DemoFormProvisioningService $formProvisioningService,
    ) {}

    public function applyDemoContentTranslations(int $rootUid): void
    {
        $map = $this->provisioningService->buildPageUidMap($rootUid);
        if (isset($map['home'])) {
            $homeUid = (int)$map['home'];
            $this->translateHomeHero($homeUid);
            $this->translateHomeSectionHeadings($homeUid);
        }
        if (isset($map['about'])) {
            $this->translateAboutPage((int)$map['about']);
        }
        if (isset($map['services'])) {
            $this->translateServicesIntro((int)$map['services']);
        }
        if (isset($map['pricing'])) {
            $this->translatePricingIntro((int)$map['pricing']);
        }
        if (isset($map['elements'])) {
            $this->translateElementsPage((int)$map['elements']);
        }
        if (isset($map['contact'])) {
            $contactUid = (int)$map['contact'];
            $this->translateContactIntro($contactUid);
            $privacyUid = (int)($map['privacy'] ?? $map['imprint'] ?? 0);
            $this->wireLocalizedContactForms($contactUid, $privacyUid);
        }
    }

    private function translateAboutPage(int $aboutUid): void
    {
        $patches = [
            1 => [
                'subheader' => 'Über mich',
                'header' => 'Designer mit Blick fürs Detail,' . "\n" . 'Entwickler mit Handwerk.',
                'bodytext' => '<p>Seit acht Jahren begleite ich Start-ups, Agenturen und Kreativteams bei Websites, die schnell laden, gut ranken und Besucher in Kunden verwandeln.</p>',
            ],
            2 => [
                'subheader' => 'À propos',
                'header' => 'Designer dans l’âme,' . "\n" . 'développeur de métier.',
                'bodytext' => '<p>Depuis huit ans, j’aide les marques à lancer des sites rapides, bien référencés et pensés pour la conversion.</p>',
            ],
        ];
        $this->patchCeByType($aboutUid, 'asft_services', $patches);
    }

    private function translateServicesIntro(int $servicesUid): void
    {
        $patches = [
            1 => [
                'header' => "Leistungen, die Ihr Business\nvoranbringen",
                'subheader' => 'Was ich anbiete',
            ],
            2 => [
                'header' => "Des services qui font avancer\nvotre activité",
                'subheader' => 'Ce que je propose',
            ],
        ];
        $this->patchCeByType($servicesUid, 'asft_services', $patches);
    }

    private function translatePricingIntro(int $pricingUid): void
    {
        $patches = [
            1 => [
                'header' => 'Klare Pakete',
                'subheader' => 'Preise',
                'bodytext' => '<p>Platzhalterpreise — im Backend anpassbar. Keine versteckten Kosten.</p>',
            ],
            2 => [
                'header' => 'Offres claires',
                'subheader' => 'Tarifs',
                'bodytext' => '<p>Tarifs indicatifs — à modifier dans le backend. Aucun frais caché.</p>',
            ],
        ];
        $this->patchCeByType($pricingUid, 'asft_pricing', $patches);
    }

    private function translateElementsPage(int $elementsUid): void
    {
        $patches = [
            1 => [
                'header' => 'Element-Showcase',
                'bodytext' => '<p>Referenzseite für Redakteure: Hero, Raster, Akkordeon und Tabs.</p>',
            ],
            2 => [
                'header' => 'Vitrine des éléments',
                'bodytext' => '<p>Page de démonstration : héros, grilles, accordéon et onglets.</p>',
            ],
        ];
        $this->patchCeByType($elementsUid, 'asft_hero', $patches);
    }

    /**
     * @param array<int, array<string, string>> $patches
     */
    private function patchCeByType(int $pageUid, string $cType, array $patches): void
    {
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        foreach ($patches as $lang => $fields) {
            $trUid = $this->findCe($pageUid, $cType, $lang);
            if ($trUid > 0) {
                $conn->update('tt_content', $fields, ['uid' => $trUid]);
            }
        }
    }

    private function wireLocalizedContactForms(int $contactUid, int $privacyPageUid): void
    {
        $this->formProvisioningService->ensureAllStorageForms($privacyPageUid);
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        foreach ([1, 2] as $lang) {
            $ceUid = $this->findCe($contactUid, 'form_formframework', $lang);
            if ($ceUid <= 0) {
                continue;
            }
            $identifier = $this->formProvisioningService->persistenceIdentifierForLanguage($lang);
            $flex = '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>'
                . '<T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
                . '<field index="settings.persistenceIdentifier"><value index="vDEF">'
                . htmlspecialchars($identifier, ENT_XML1)
                . '</value></field></language></sheet></data></T3FlexForms>';
            $conn->update('tt_content', ['pi_flexform' => $flex], ['uid' => $ceUid]);
        }
    }

    private function translateHomeSectionHeadings(int $homeUid): void
    {
        $patches = [
            'asft_services' => [
                1 => [
                    'subheader' => 'Was ich anbiete',
                    'header' => "Leistungen, die Ihr Business\nvoranbringen",
                ],
                2 => [
                    'subheader' => 'Ce que je propose',
                    'header' => "Des services qui font avancer\nvotre activité",
                ],
            ],
            'asft_projects' => [
                1 => [
                    'subheader' => 'Ausgewählte Arbeiten',
                    'header' => 'Aktuelle Projekte',
                ],
                2 => [
                    'subheader' => 'Travaux sélectionnés',
                    'header' => 'Projets récents',
                ],
            ],
            'asft_testimonials' => [
                1 => ['subheader' => 'Kundenstimmen', 'header' => 'Was Kunden sagen'],
                2 => ['subheader' => 'Avis clients', 'header' => 'Ce que disent les clients'],
            ],
        ];
        foreach ($patches as $cType => $byLang) {
            $this->patchCeByType($homeUid, $cType, $byLang);
        }
    }

    private function translateHomeHero(int $homeUid): void
    {
        $heroUid = $this->findCe($homeUid, 'asft_hero', 0);
        if ($heroUid <= 0) {
            return;
        }
        $patches = [
            1 => [
                'header' => 'Ich entwickle',
                'tx_asft_rotating_words' => 'Websites, Marken, Shops, Erlebnisse',
                'tx_asft_header_line2' => 'die in Erinnerung bleiben.',
                'tx_asft_link_label' => 'Projekte ansehen →',
                'tx_asft_link2_label' => 'Preise ansehen',
            ],
            2 => [
                'header' => 'Je conçois',
                'tx_asft_rotating_words' => 'sites web, marques, boutiques, expériences',
                'tx_asft_header_line2' => 'dont on se souvient.',
                'tx_asft_link_label' => 'Voir mes projets →',
                'tx_asft_link2_label' => 'Voir les tarifs',
            ],
        ];
        foreach ($patches as $lang => $fields) {
            $trUid = $this->findCe($homeUid, 'asft_hero', $lang);
            if ($trUid > 0) {
                $this->connectionPool->getConnectionForTable('tt_content')->update('tt_content', $fields, ['uid' => $trUid]);
            }
        }
    }

    private function translateContactIntro(int $contactUid): void
    {
        $introUid = $this->findCe($contactUid, 'text', 0);
        if ($introUid <= 0) {
            return;
        }
        $conn = $this->connectionPool->getConnectionForTable('tt_content');
        $conn->update('tt_content', [
            'header' => "Let's build something\ngreat together",
        ], ['uid' => $introUid]);
        $patches = [
            1 => [
                'header' => "Lassen wir etwas\ngroßartiges bauen",
                'bodytext' => '<p>Beschreiben Sie Ihr Projekt — ich melde mich innerhalb eines Werktags.</p>',
            ],
            2 => [
                'header' => "Construisons quelque chose\nde grand ensemble",
                'bodytext' => '<p>Décrivez votre besoin — je réponds sous un jour ouvré.</p>',
            ],
        ];
        foreach ($patches as $lang => $fields) {
            $trUid = $this->findCe($contactUid, 'text', $lang);
            if ($trUid > 0) {
                $conn->update('tt_content', $fields, ['uid' => $trUid]);
            }
        }
    }

    private function findCe(int $pageUid, string $cType, int $languageId): int
    {
        $storagePid = $pageUid;
        if ($languageId > 0) {
            $storagePid = $this->resolveTranslatedPageUid($pageUid, $languageId);
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('tt_content')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('pid', $storagePid),
            $qb->expr()->eq('CType', $qb->createNamedParameter($cType)),
            $qb->expr()->eq('sys_language_uid', $languageId)
        )->orderBy('sorting')->setMaxResults(1)->executeQuery()->fetchAssociative();
        return (int)($row['uid'] ?? 0);
    }

    private function resolveTranslatedPageUid(int $defaultPageUid, int $languageId): int
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('pages');
        $qb->getRestrictions()->removeAll();
        $row = $qb->select('uid')->from('pages')->where(
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('sys_language_uid', $languageId),
            $qb->expr()->eq('l10n_parent', $defaultPageUid)
        )->setMaxResults(1)->executeQuery()->fetchAssociative();
        if ($row !== false) {
            return (int)$row['uid'];
        }
        return $defaultPageUid;
    }
}