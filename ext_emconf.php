<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'AS Freelancer Theme',
    'description' => 'Modern animated freelancer portfolio theme for TYPO3 v14 with Camino-style site set, classic TCA content elements, portfolio records, EXT:news blog integration, EN/DE/FR localization, self-hosted fonts and GSAP motion, dark mode, GDPR contact form, Schema.org JSON-LD, backend previews and one-click demo import.',
    'category' => 'templates',
    'author' => 'Ayush Singh',
    'author_email' => '70ayush@gmail.com',
    'author_company' => 'Ayush Singh',
    'state' => 'stable',
    'version' => '1.0.1',
    'constraints' => [
        'depends' => [
            'typo3' => '14.0.0-14.99.99',
            'php' => '8.2.0-8.5.99',
            'fluid_styled_content' => '14.0.0-14.99.99',
            'seo' => '14.0.0-14.99.99',
            'news' => '14.0.0-14.99.99',
            'form' => '14.0.0-14.99.99',
            'impexp' => '14.0.0-14.99.99',
            'container' => '3.2.4-3.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];