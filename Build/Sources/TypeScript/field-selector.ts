/*!
 * This file is part of the "l10ntable_extended" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

/**
 * Dialog to select the page fields to edit, based on the Core template "ColumnSelector"
 */
import Modal from '@typo3/backend/modal.js';
import type { ModalElement } from '@typo3/backend/modal.js';
import Notification from '@typo3/backend/notification.js';
import { SeverityEnum } from '@typo3/backend/enum/severity.js';
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import RegularEvent from '@typo3/core/event/regular-event.js';

declare const TYPO3: {
  settings: {
    ajaxUrls: Record<'l10ntable_extended_field_selector' | 'l10ntable_extended_field_selector_update', string>
  }
};

new RegularEvent('click', (event: Event, button?: Element): void => {
  if (button instanceof HTMLElement) {
    openFieldSelector(button.dataset);
  }
}).delegateTo(document, '[data-l10ntable-extended-field-selector]');

function openFieldSelector(labels: DOMStringMap): void {
  const { title = '', buttonClose = '', buttonReset = '', buttonOk = '', errorMessage = '' } = labels;
  const modal = Modal.advanced({
    type: Modal.types.ajax,
    content: TYPO3.settings.ajaxUrls.l10ntable_extended_field_selector,
    title,
    severity: SeverityEnum.notice,
    size: Modal.sizes.medium,
    buttons: [
      {
        text: buttonClose,
        active: true,
        btnClass: 'btn-default',
        name: 'cancel',
        trigger: (event: Event, modal: ModalElement): void => modal.hideModal(),
      },
      { text: buttonReset, btnClass: 'btn-default', name: 'reset' },
      { text: buttonOk, btnClass: 'btn-primary', name: 'update', form: 'columnSelectorForm' },
    ],
  });
  // Only once: TYPO3 v13 requests slowly loading content twice, but keeps the form
  modal.addEventListener('modal-loaded', () => initializeForm(modal, errorMessage), { once: true });
}

function initializeForm(modal: ModalElement, errorMessage: string): void {
  // No "instanceof" for these elements: the modal belongs to the top window, not to the module frame
  const form = modal.querySelector<HTMLFormElement>('#columnSelectorForm');
  const filter = modal.querySelector<HTMLInputElement>('input[name="columns-filter"]');
  const resetInput = modal.querySelector<HTMLInputElement>('input[name="reset"]');
  const resetButton = modal.querySelector<HTMLButtonElement>('button[name="reset"]');
  const updateButton = modal.querySelector<HTMLButtonElement>('button[name="update"]');
  if (!form || !filter || !resetInput || !resetButton || !updateButton) {
    // TYPO3 v13 answers with the login page if the session has expired. Reloading opens it properly.
    Modal.dismiss();
    reloadModule();
    return;
  }
  const containers = form.querySelectorAll<HTMLElement>('.t3js-column-selector-container');
  const checkboxes = Array.from(form.querySelectorAll<HTMLInputElement>('.t3js-column-selector'));
  const bulkButtons = form.querySelectorAll<HTMLButtonElement>('button[data-action]');
  const getVisibleCheckboxes = () => checkboxes.filter((checkbox) => checkbox.closest('[hidden]') === null);

  const updateActions = (): void => {
    const visibleCheckboxes = getVisibleCheckboxes();
    const allChecked = visibleCheckboxes.every((checkbox) => checkbox.checked);
    const noneChecked = visibleCheckboxes.every((checkbox) => !checkbox.checked);
    bulkButtons.forEach(({ classList, dataset: { action } }) => {
      classList.toggle('disabled', (action === 'select-all' && allChecked) || (action === 'select-none' && noneChecked));
    });
    const isReset = resetInput.value === '1';
    updateButton.disabled = !isReset && checkboxes.every((checkbox) => !checkbox.checked);
  };
  const selectionChanged = (): void => {
    resetInput.value = '';
    updateActions();
  };
  const applyFilter = (): void => {
    const searchTerm = filter.value.trim().toLowerCase();
    containers.forEach((container) => {
      container.hidden = !container.textContent.toLowerCase().includes(searchTerm);
    });
    updateActions();
  };

  filter.addEventListener('input', applyFilter);
  filter.addEventListener('keydown', (event) => {
    // Clear the search term instead of closing the modal
    if (event.key === 'Escape' && filter.value !== '') {
      event.preventDefault();
      event.stopImmediatePropagation();
      filter.value = '';
      applyFilter();
    }
  });
  checkboxes.forEach((checkbox) => checkbox.addEventListener('change', selectionChanged));
  bulkButtons.forEach((button) => button.addEventListener('click', () => {
    const { action } = button.dataset;
    getVisibleCheckboxes().forEach((checkbox) => {
      checkbox.checked = action === 'select-toggle' ? !checkbox.checked : action === 'select-all';
    });
    selectionChanged();
  }));
  resetButton.addEventListener('click', () => {
    const defaultFields = resetInput.dataset.defaultFields?.split(',') ?? [];
    checkboxes.forEach((checkbox) => {
      checkbox.checked = defaultFields.includes(checkbox.value);
    });
    resetInput.value = '1';
    updateActions();
  });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    // No changes and no second request while the selection is saved
    form.inert = true;
    resetButton.disabled = true;
    updateButton.disabled = true;
    if (await saveSelection(new FormData(form))) {
      reloadModule();
    } else {
      Notification.error(errorMessage);
    }
    Modal.dismiss();
  });
  updateActions();
}

function reloadModule(): void {
  // No reload(), it would repeat the POST request of the depth and language selectors
  window.location.assign(window.location.pathname + window.location.search);
}

async function saveSelection(data: FormData): Promise<boolean> {
  try {
    const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.l10ntable_extended_field_selector_update).post(data);
    const result: { success?: boolean } = await response.resolve();
    // The login page has no "success"
    return result.success === true;
  } catch {
    return false;
  }
}
