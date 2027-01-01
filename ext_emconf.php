<?php
$EM_CONF[$_EXTKEY] = [
    'title' => 'AS Freelancer Theme',
    'description' => 'Modern accessible freelancer portfolio theme for TYPO3 v14 with site set, content elements, dark mode, local GSAP animation and SEO/AEO/GEO schema.',
    'category' => 'templates',
    'author' => 'Ayush Singh',
    'author_email' => 'hello@ayush404.in',
    'author_company' => '',
    'state' => 'beta',
    'version' => '0.2.0',
    'constraints' => [
        'depends' => ['typo3' => '14.0.0-14.99.99', 'php' => '8.2.0-8.5.99', 'fluid_styled_content' => '14.0.0-14.99.99'],
        'conflicts' => [], 'suggests' => ['seo' => '14.0.0-14.99.99', 'form' => '14.0.0-14.99.99', 'impexp' => '14.0.0-14.99.99'],
    ],
    'autoload' => ['psr-4' => ['AS\\AsFreelancerTheme\\' => 'Classes']],
];
