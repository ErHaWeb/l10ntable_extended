<?php

declare(strict_types=1);

/*
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace ErHaWeb\L10ntableExtended\EventListener;

use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\Buttons\GenericButton;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Info\Controller\Event\ModifyInfoModuleContentEvent;

/**
 * Adds the "Select fields" action to the doc header of the Localization Overview.
 */
final readonly class LocalizationOverviewIntegration
{
    private const LANGUAGE_FILE = 'LLL:EXT:l10ntable_extended/Resources/Private/Language/locallang_be.xlf:';

    public function __construct(
        private IconFactory $iconFactory,
        private PageRenderer $pageRenderer,
    ) {}

    #[AsEventListener('l10ntable-extended/localization-overview')]
    public function __invoke(ModifyInfoModuleContentEvent $event): void
    {
        $pageId = (int)($event->getRequest()->getQueryParams()['id'] ?? 0);
        if ($event->getCurrentModule()->getIdentifier() !== 'web_info_translations'
            || $pageId === 0
            || !$event->hasAccess()
            || !$GLOBALS['BE_USER']->check('tables_modify', 'pages')
        ) {
            return;
        }
        $languageService = $GLOBALS['LANG'];
        $button = GeneralUtility::makeInstance(GenericButton::class)
            ->setLabel($languageService->sL(self::LANGUAGE_FILE . 'button.selectFields'))
            ->setShowLabelText(true)
            ->setIcon($this->iconFactory->getIcon('actions-options', IconSize::SMALL))
            ->setAttributes([
                'type' => 'button',
                'data-l10ntable-extended-field-selector' => 'true',
                'data-title' => $languageService->sL(self::LANGUAGE_FILE . 'modal.title'),
                'data-button-close' => $languageService->sL('LLL:EXT:core/Resources/Private/Language/locallang_core.xlf:labels.cancel'),
                'data-button-reset' => $languageService->sL(self::LANGUAGE_FILE . 'modal.reset'),
                'data-button-ok' => $languageService->sL('LLL:EXT:backend/Resources/Private/Language/locallang_column_selector.xlf:updateColumnView'),
                'data-error-message' => $languageService->sL(self::LANGUAGE_FILE . 'error.update'),
            ]);
        $event->getModuleTemplate()
            ->getDocHeaderComponent()
            ->getButtonBar()
            ->addButton($button, ButtonBar::BUTTON_POSITION_LEFT, 3);
        $this->pageRenderer->loadJavaScriptModule('@erhaweb/l10ntable-extended/field-selector.js');
    }
}
