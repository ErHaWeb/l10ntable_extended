<?php

declare(strict_types=1);

// Plain names, compared case-insensitively, see typo3/tailor
return [
    // Beginning of the path
    'directories' => [
        '.',
        'Build',
        'Documentation-GENERATED-temp',
        'openspec',
        'tailor-version-artefact',
        'Tests',
        'var',
    ],
    // End of the file name in any directory
    'files' => [
        '.DS_Store',
        '.editorconfig',
        '.gitattributes',
        '.gitignore',
        'AGENTS.md',
        'CLAUDE.md',
        'composer.lock',
        'crowdin.yml',
        'MAINTENANCE.md',
        // Translations are provided by the language packs
        '.locallang_be.xlf',
    ],
];
