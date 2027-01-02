<?php

declare(strict_types=1);

namespace AS\AsFreelancerTheme\Demo;

/**
 * Reference blog articles (Build/ReferenceDesign/demo) for EXT:news demo seeding.
 */
final class DemoReferenceNewsCatalog
{
    /** @return list<string> */
    public static function englishTitles(): array
    {
        return array_column(self::articles(), 'title');
    }

    /** @return list<array<string, mixed>> */
    public static function articles(): array
    {
        $teaser = 'Placeholder article — edit in the TYPO3 backend.';

        return [
            [
                'title' => '10 website mistakes costing you clients',
                'slug' => '10-website-mistakes-costing-you-clients',
                'category' => 'Design',
                'image' => 'blog1.jpg',
                'teaser' => $teaser,
                'bodytext' => '<p>Small layout, speed, and trust issues compound. Fixing hierarchy, mobile spacing and clear calls to action usually pays off faster than a full rebrand.</p>',
                'de' => [
                    'title' => '10 Website-Fehler, die Ihnen Kunden kosten',
                    'teaser' => 'Typische UX- und Vertrauensprobleme — und wie Sie sie ohne Relaunch beheben.',
                    'bodytext' => '<p>Kleine Layout-, Geschwindigkeits- und Vertrauensprobleme summieren sich. Klare Hierarchie, mobiles Spacing und starke CTAs helfen oft schneller als ein kompletter Relaunch.</p>',
                ],
                'fr' => [
                    'title' => '10 erreurs de site web qui vous font perdre des clients',
                    'teaser' => 'Les problèmes UX et de confiance les plus courants — et comment les corriger sans tout refaire.',
                    'bodytext' => '<p>Les petits problèmes de mise en page, de vitesse et de confiance s’additionnent. Une hiérarchie claire et des appels à l’action lisibles paient souvent plus vite qu’une refonte totale.</p>',
                ],
            ],
            [
                'title' => 'TYPO3 vs WordPress in 2027: honest comparison',
                'slug' => 'typo3-vs-wordpress-2027',
                'category' => 'Development',
                'image' => 'blog2.jpg',
                'teaser' => $teaser,
                'bodytext' => '<p>Structured records, multilingual routing and editor guardrails are TYPO3 strengths. WordPress still wins on plugin volume — pick the stack that matches governance and team skills.</p>',
                'de' => [
                    'title' => 'TYPO3 vs. WordPress 2027: ehrlicher Vergleich',
                    'teaser' => 'Wann strukturierte TYPO3-Daten die bessere Wahl sind — und wann nicht.',
                    'bodytext' => '<p>Strukturierte Datensätze, Mehrsprachigkeit und klare Editor-Workflows sind TYPO3-Stärken. WordPress punktet bei Plugin-Vielfalt — wählen Sie passend zu Team und Governance.</p>',
                ],
                'fr' => [
                    'title' => 'TYPO3 vs WordPress en 2027 : comparaison honnête',
                    'teaser' => 'Quand les enregistrements structurés TYPO3 valent le coup — et quand ils ne le valent pas.',
                    'bodytext' => '<p>Les enregistrements structurés, le multilingue et les garde-fous éditoriaux sont les forces de TYPO3. WordPress reste roi des extensions — choisissez selon votre équipe.</p>',
                ],
            ],
            [
                'title' => "How I cut a client's load time by 71%",
                'slug' => 'cut-client-load-time-71-percent',
                'category' => 'Performance',
                'image' => 'blog3.jpg',
                'teaser' => $teaser,
                'bodytext' => '<p>Self-hosted fonts, responsive images, lean CSS and deferring non-critical motion moved Core Web Vitals from “needs work” to green in one sprint.</p>',
                'de' => [
                    'title' => 'So habe ich die Ladezeit eines Kunden um 71 % gesenkt',
                    'teaser' => 'Selbst gehostete Schriften, schlankes CSS und Bilder in TYPO3 FAL.',
                    'bodytext' => '<p>Lokale Schriften, responsive Bilder, schlankes CSS und weniger Blocking-Skripte brachten die Core Web Vitals in einem Sprint auf Grün.</p>',
                ],
                'fr' => [
                    'title' => 'Comment j’ai réduit le temps de chargement d’un client de 71 %',
                    'teaser' => 'Polices auto-hébergées, CSS léger et images FAL dans TYPO3.',
                    'bodytext' => '<p>Polices locales, images responsive, CSS léger et moins de scripts bloquants ont fait passer les Core Web Vitals au vert en un sprint.</p>',
                ],
            ],
        ];
    }
}