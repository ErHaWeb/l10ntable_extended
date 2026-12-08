<?php

/**
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */
$EM_CONF[$_EXTKEY] = [
    'title' => 'Extended Localization Overview',
    'description' => 'Select the page fields to edit in TYPO3\'s Localization Overview.',
    'category' => 'module',
    'author' => 'Eric Harrer',
    'author_email' => 'info@eric-harrer.de',
    'author_company' => 'eric-harrer.de',
    'state' => 'stable',
    'version' => '1.0.3',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.18-14.3.99',
            'backend' => '13.4.18-14.3.99',
            'info' => '13.4.18-14.3.99',
            'php' => '8.2.0-8.99.99',
        ],
    ],
];
