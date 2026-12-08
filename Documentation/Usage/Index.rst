..  _usage:

=====
Usage
=====

Open the :guilabel:`Localization Overview` and select a page in the page tree.
The module is located in :guilabel:`Content > Status` in TYPO3 v14 and in
:guilabel:`Web > Info` in TYPO3 v13.

..  figure:: /Images/LocalizationOverview.png
    :alt: Localization Overview of a page tree in English, German, French and Italian with visible, hidden and missing translations and the button "Select fields" in the doc header

    :guilabel:`Localization Overview` with the button :guilabel:`Select fields`

..  _usage-field-selector:

Selecting fields
================

:guilabel:`Select fields` in the doc header opens the dialog
:guilabel:`Select fields to edit`.

..  figure:: /Images/FieldSelectorLocalizationOverview.png
    :alt: Dialog "Select fields to edit" with search field, bulk actions, five selected fields and the buttons "Cancel", "Reset to default" and "Update"

    Five fields are selected for editing

*   The search field finds labels and field names.
*   :guilabel:`Check all`, :guilabel:`Uncheck all` and
    :guilabel:`Toggle selection` only change the fields that match the search.
*   :guilabel:`Update` stores the selection and reloads the module. The button
    is disabled while no field is selected.
*   :guilabel:`Reset to default` selects the default fields of TYPO3.
    :guilabel:`Update` then removes the individual selection. Changing a field
    before that makes the selection individual again.
*   :guilabel:`Cancel` discards all changes.

..  _usage-editing:

Editing the pages of a language
===============================

The edit button in the header of a language column opens all listed pages of
this language with the selected fields. Its label is
:guilabel:`Edit all page properties` for the default language and
:guilabel:`Edit all translated page properties` for translations
(:guilabel:`Edit all language overlay records` in TYPO3 v13).

..  figure:: /Images/LocalizationOverviewEditTranslations.png
    :alt: Editing form with the German translations of the pages "Products" and "Servo motors", restricted to the selected fields

    The German translations of the product pages with the selected fields

Without an individual selection, the buttons open the default fields of TYPO3:
:sql:`title`, :sql:`nav_title` and :sql:`hidden`, for the default language also
:sql:`l18n_cfg`.

..  _usage-record-context:

Fields in the editing form
==========================

For every page, the editing form of TYPO3 decides which of the selected fields
it shows. A field can be missing because of

*   the page type,
*   display conditions, for example for :sql:`TSconfig` and :sql:`editlock`,
    which are only shown to administrators,
*   `TCEFORM` settings in the page TSconfig.

If none of the selected fields is available, the page is listed without fields.

In translations, the TCA configuration of the field matters as well:

:ref:`l10n_mode <t3tca:columns-properties-l10n-mode>` = `exclude`
    The field, for example :sql:`l18n_cfg`, is not shown. In combination with
    :ref:`l10n_display <t3tca:columns-properties-l10n-display>` =
    `defaultAsReadonly`, the value of the default language is shown read-only.

:ref:`allowLanguageSynchronization <t3tca:tca-property-behaviour-allowlanguagesynchronization>`
    Every translation either has a custom value or takes over the value of the
    default language or of its source language. The source language is the
    language the page was translated from.

    For relations such as :sql:`media`, this setting applies to the relation
    itself. Translatable properties of the related records, for example the
    alternative text of a file reference, can still be edited in the
    translation.

The field selection only restricts the fields displayed in the editing form.
TYPO3's regular DataHandler processing, including language synchronization,
remains unaffected. Fields and relations outside the selection are not edited
directly, but their values may change as a result of this processing.

..  _usage-offered-fields:

Available fields
================

The dialog lists all fields of the :sql:`pages` table that are configured in the
TCA, including fields added by other extensions, except

*   technical fields that TYPO3 maintains itself, for example the language and
    the modification date,
*   fields that cannot be edited (type `none` or `passthrough`, `readOnly`),
*   fields that are not included in the :guilabel:`Allowed fields` of an
    editor's backend user groups.

..  _usage-persistence:

Stored selection
================

The selection belongs to the backend user and applies to all pages, sites and
languages. It is kept after a logout and is independent of the columns selected
in the :guilabel:`Records` module (:guilabel:`List` in TYPO3 v13).

Stored fields that are no longer available, for example after a change of
permissions, are ignored. If no field remains, the default fields of TYPO3 are
used.
