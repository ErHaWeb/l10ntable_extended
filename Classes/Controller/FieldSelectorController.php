<?php

declare(strict_types=1);

/*
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace ErHaWeb\L10ntableExtended\Controller;

use ErHaWeb\L10ntableExtended\Service\PageFieldSelection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Renders the form of the Core column selector with the page fields and stores the selection.
 * Access to the Localization Overview is checked by Core, see Configuration/Backend/AjaxRoutes.php.
 */
#[AsController]
final readonly class FieldSelectorController
{
    public function __construct(
        private PageFieldSelection $pageFieldSelection,
        private BackendViewFactory $backendViewFactory,
    ) {}

    public function renderAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$GLOBALS['BE_USER']->check('tables_modify', 'pages')) {
            return new Response(null, 403);
        }
        $selectedFields = $this->pageFieldSelection->getSelectedFields();
        $checkedFields = $selectedFields ?: PageFieldSelection::DEFAULT_FIELDS;
        $columns = [];
        foreach ($this->pageFieldSelection->getOfferedFields() as $fieldName => $label) {
            $columns[] = [
                'name' => $fieldName,
                'label' => $GLOBALS['LANG']->sL($label),
                'selected' => in_array($fieldName, $checkedFields, true),
            ];
        }
        $view = $this->backendViewFactory->create($request, ['typo3/cms-backend']);
        $view->assignMultiple(['table' => 'pages', 'columns' => $columns]);
        // Part of the form: "1" as long as the TYPO3 default applies, emptied when a field is changed
        $resetInput = '<input ' . GeneralUtility::implodeAttributes([
            'type' => 'hidden',
            'name' => 'reset',
            'form' => 'columnSelectorForm',
            'value' => $selectedFields === [] ? '1' : '',
            'data-default-fields' => implode(',', PageFieldSelection::DEFAULT_FIELDS),
        ], true, true) . '>';
        return new HtmlResponse($view->render('ColumnSelector') . $resetInput);
    }

    public function updateAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$GLOBALS['BE_USER']->check('tables_modify', 'pages')) {
            return new Response(null, 403);
        }
        $body = (array)$request->getParsedBody();
        $isReset = !empty($body['reset']);
        $fields = $isReset ? [] : $this->pageFieldSelection->filterFields($body['selectedColumns'] ?? null);
        // The dialog prevents an empty selection, a manipulated request does not
        if ($fields === [] && !$isReset) {
            return new JsonResponse(['success' => false]);
        }
        $this->pageFieldSelection->storeSelectedFields($fields);
        return new JsonResponse(['success' => true]);
    }
}
