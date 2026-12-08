<?php

declare(strict_types=1);

use TYPO3\CodingStandards\CsFixerConfig;

$config = CsFixerConfig::create();
$config
    ->setCacheFile(__DIR__ . '/../../.cache/php-cs-fixer.cache')
    ->getFinder()
    ->in(__DIR__ . '/../../Classes')
    ->in(__DIR__ . '/../../Configuration')
    ->in(__DIR__ . '/../../Tests')
    ->in(__DIR__ . '/../../Build')
    ->append([__DIR__ . '/../../ext_emconf.php']);

return $config;
