..  _introduction:

============
Introduction
============

The :guilabel:`Localization Overview` of TYPO3 can open all listed pages of a
language in one editing form. The fields of this form are fixed: title,
navigation title and visibility, plus the localization settings for the default
language.

With this extension, all backend users select the page fields they want to
edit. For example, the subtitles, URL segments and descriptions for search
engines of a whole page tree can be translated in one form.

..  figure:: /Images/FieldSelectorLocalizationOverview.png
    :alt: Dialog "Select fields to edit" with the selected fields page title, URL segment, alternative navigation title, subtitle and description for search engines

    Selecting the page fields to edit

..  _introduction-features:

Features
========

*   The fields are selected directly in the :guilabel:`Localization Overview`.
    Page fields added by other extensions are available as well.
*   The selection applies to the default language and to all translations.
*   It is stored per backend user. The default fields of TYPO3 can be restored
    at any time.
*   No configuration is required. Permissions, dialog and editing form are those
    of TYPO3.
*   All other backend modules stay unchanged.

..  _introduction-compatibility:

Compatibility
=============

..  csv-table::
    :header: "Extension", "TYPO3", "PHP"

    "2.x", "13.4 LTS (13.4.18 or higher), 14.3 LTS", ">= 8.2"
    "1.x", "12.4 LTS, 13.4 LTS", "8.1 - 8.3"
