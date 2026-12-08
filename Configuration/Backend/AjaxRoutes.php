<?php

declare(strict_types=1);

use ErHaWeb\L10ntableExtended\Controller\FieldSelectorController;

return [
    'l10ntable_extended_field_selector' => [
        'path' => '/l10ntable-extended/field-selector',
        'target' => FieldSelectorController::class . '::renderAction',
        'methods' => ['GET'],
        'inheritAccessFromModule' => 'web_info_translations',
    ],
    'l10ntable_extended_field_selector_update' => [
        'path' => '/l10ntable-extended/field-selector/update',
        'target' => FieldSelectorController::class . '::updateAction',
        'methods' => ['POST'],
        'inheritAccessFromModule' => 'web_info_translations',
    ],
];
