<?php

declare(strict_types=1);

/*
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace ErHaWeb\L10ntableExtended\Routing;

use ErHaWeb\L10ntableExtended\Service\PageFieldSelection;
use Psr\Http\Message\UriInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;

/**
 * Replaces the field restriction of the bulk edit links with the field selection of the user.
 * Only injected into the Localization Overview controller, see Configuration/Services.yaml.
 */
final class LocalizationOverviewUriBuilder extends UriBuilder
{
    private PageFieldSelection $pageFieldSelection;

    public function injectPageFieldSelection(PageFieldSelection $pageFieldSelection): void
    {
        $this->pageFieldSelection = $pageFieldSelection;
    }

    /**
     * @param array<array-key, mixed> $parameters
     */
    public function buildUriFromRoute($name, $parameters = [], $referenceType = self::ABSOLUTE_PATH): UriInterface
    {
        if ($name === 'record_edit' && !empty($parameters['columnsOnly']['pages'])) {
            $selectedFields = $this->pageFieldSelection->getSelectedFields();
            // An empty list would open the unrestricted editing form
            if ($selectedFields !== []) {
                $parameters['columnsOnly']['pages'] = $selectedFields;
            }
        }
        return parent::buildUriFromRoute($name, $parameters, $referenceType);
    }
}
