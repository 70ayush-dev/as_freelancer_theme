<?php

declare(strict_types=1);

use AS\AsFreelancerTheme\Http\Middleware\CollapseHtmlBlankLinesMiddleware;

return [
    'frontend' => [
        'asft/collapse-html-blank-lines' => [
            'target' => CollapseHtmlBlankLinesMiddleware::class,
            'before' => [
                'typo3/cms-core/response-propagation',
            ],
            'after' => [
                'typo3/cms-frontend/content-length-headers',
            ],
        ],
    ],
];