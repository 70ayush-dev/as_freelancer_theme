<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

/**
 * DE/FR field overrides for demo inline items (keyed by English title).
 *
 * @internal
 */
final class DemoInlineItemTranslationCatalog
{
    /**
     * @return array{title?: string, subtitle?: string, bodytext?: string, tags?: string, link_label?: string}
     */
    public static function overrides(int $languageId, string $enTitle): array
    {
        if ($languageId !== 1 && $languageId !== 2) {
            return [];
        }
        $table = self::TABLE[$enTitle] ?? [];
        return $table[$languageId] ?? [];
    }

    /** @var array<string, array<int, array<string, string>>> */
    private const TABLE = [
        '120+' => [
            1 => ['subtitle' => 'Abgeschlossene Projekte'],
            2 => ['subtitle' => 'Projets livrés'],
        ],
        '8 yrs' => [
            1 => ['subtitle' => 'Erfahrung'],
            2 => ['subtitle' => 'Expérience'],
        ],
        '98%' => [
            1 => ['subtitle' => 'Zufriedene Kunden'],
            2 => ['subtitle' => 'Clients satisfaits'],
        ],
        'Web Design' => [
            1 => ['bodytext' => 'Moderne, conversion-orientierte Websites — passend zu Marke und Zielgruppe.'],
            2 => ['bodytext' => 'Sites modernes et orientés conversion, alignés sur votre marque.'],
        ],
        'TYPO3 Development' => [
            1 => ['bodytext' => 'Schnelle, sichere TYPO3-Projekte — Extensions, Content Blocks, Fluid.'],
            2 => ['bodytext' => 'TYPO3 rapides et sécurisés — extensions, content blocks, Fluid.'],
        ],
        'E-commerce' => [
            1 => ['bodytext' => 'Shops, die verkaufen: Produktseiten, Checkout und Zahlungen.'],
            2 => ['bodytext' => 'Boutiques qui convertissent : fiches produits, paiement, checkout.'],
        ],
        'Branding' => [
            1 => ['bodytext' => 'Logos und Identitäten, die kleine Marken etabliert wirken lassen.'],
            2 => ['bodytext' => 'Logos et identités qui donnent du sérieux aux petites marques.'],
        ],
        'SEO & Speed' => [
            1 => ['bodytext' => 'Technisches SEO, Core Web Vitals und Barrierefreiheit von Anfang an.'],
            2 => ['bodytext' => 'SEO technique, Core Web Vitals et accessibilité dès le départ.'],
        ],
        'Care & Support' => [
            1 => ['bodytext' => 'Updates, Backups, Monitoring und kleine Verbesserungen monatlich.'],
            2 => ['bodytext' => 'Mises à jour, sauvegardes, monitoring et petites évolutions chaque mois.'],
        ],
        'Lumen Studio' => [
            1 => ['subtitle' => 'Markenauftritt für ein Fotostudio'],
            2 => ['subtitle' => 'Site de marque pour un studio photo'],
        ],
        'Northwind Coffee' => [
            1 => ['subtitle' => 'Onlineshop, +64 % Umsatz'],
            2 => ['subtitle' => 'Boutique en ligne, +64 % de ventes'],
        ],
        'Atlas Legal' => [
            1 => ['subtitle' => 'Unternehmensseite mit Kundenportal'],
            2 => ['subtitle' => 'Site corporate avec portail clients'],
        ],
        'Bloom Cosmetics' => [
            1 => ['subtitle' => 'Relaunch von Identität & Packaging'],
            2 => ['subtitle' => 'Refonte identité et packaging'],
        ],
        'Sarah Miller' => [
            1 => ['bodytext' => '„Alex hat unsere Website in Rekordzeit neu gedacht. Umsatz +40 % im ersten Quartal.“'],
            2 => ['bodytext' => '« Alex a repensé notre site en un temps record. +40 % de ventes au premier trimestre. »'],
        ],
        'James Okafor' => [
            1 => ['bodytext' => '„Endlich ein Entwickler, der Design und TYPO3 wirklich versteht.“'],
            2 => ['bodytext' => '« Enfin un développeur qui maîtrise design et TYPO3. »'],
        ],
        'Emma Laurent' => [
            1 => ['bodytext' => '„Professionell, kreativ und immer erreichbar. Absolute Empfehlung.“'],
            2 => ['bodytext' => '« Professionnel, créatif et toujours disponible. Je recommande. »'],
        ],
        'Starter' => [
            1 => ['subtitle' => 'Für Landingpages & kleine Sites', 'link_label' => 'Starter wählen'],
            2 => ['subtitle' => 'Landing pages et petits sites', 'link_label' => 'Choisir Starter'],
        ],
        'Business' => [
            1 => ['subtitle' => 'Für wachsende Unternehmen', 'tags' => 'Beliebtestes', 'link_label' => 'Business starten'],
            2 => ['subtitle' => 'Pour les entreprises en croissance', 'tags' => 'Le plus populaire', 'link_label' => 'Lancer Business'],
        ],
        'Premium' => [
            1 => ['subtitle' => 'Shops & individuelle Builds', 'link_label' => 'Premium anfragen'],
            2 => ['subtitle' => 'Boutiques et projets sur mesure', 'link_label' => 'Demander Premium'],
        ],
        'Design' => [
            1 => ['bodytext' => 'Markenidentität, UI/UX, Designsysteme und Prototypen.'],
            2 => ['bodytext' => 'Identité de marque, UI/UX, design systems et prototypes.'],
        ],
        'Development' => [
            1 => ['bodytext' => 'TYPO3, PHP und moderne Front-ends — wartbarer Code.'],
            2 => ['bodytext' => 'TYPO3, PHP et front-end moderne — code maintenable.'],
        ],
        'Growth' => [
            1 => ['bodytext' => 'SEO, Performance und Barrierefreiheit von Tag eins.'],
            2 => ['bodytext' => 'SEO, performance et accessibilité dès le premier jour.'],
        ],
        'How long does a website take?' => [
            1 => ['title' => 'Wie lange dauert eine Website?', 'bodytext' => 'Landingpages oft 2–3 Wochen, größere TYPO3-Projekte 6–10 Wochen.'],
            2 => ['title' => 'Combien de temps pour un site ?', 'bodytext' => 'Landing : 2–3 semaines ; gros TYPO3 : 6–10 semaines.'],
        ],
        'Do you work remotely?' => [
            1 => ['title' => 'Arbeiten Sie remote?', 'bodytext' => 'Ja — weltweit per Video, Slack und geteilten Figma-Dateien.'],
            2 => ['title' => 'Travaillez-vous à distance ?', 'bodytext' => 'Oui — partout, en visio, Slack et Figma partagé.'],
        ],
        'Can I edit the site myself?' => [
            1 => ['title' => 'Kann ich die Site selbst pflegen?', 'bodytext' => 'Ja. TYPO3-Backend und Kurzschulung sind in jedem Paket.'],
            2 => ['title' => 'Puis-je modifier le site moi-même ?', 'bodytext' => 'Oui. Backend TYPO3 et formation courte inclus.'],
        ],
        'What do you need to start?' => [
            1 => ['title' => 'Was brauchen Sie zum Start?', 'bodytext' => 'Kurzer Call, Logo/Inhalte falls vorhanden, 50 % Anzahlung.'],
            2 => ['title' => 'De quoi avez-vous besoin pour démarrer ?', 'bodytext' => 'Un appel, logo/contenus si possible, acompte 50 %.'],
        ],
    ];
}