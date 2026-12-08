..  _upgrade:

========================
Upgrade from version 1.x
========================

In version 1.x, the fields were defined in User TSconfig or in the
:guilabel:`User Settings`. In version 2, backend users select them directly in
the :guilabel:`Localization Overview`.

..  _upgrade-reasons:

Reasons for the change
======================

Selection where it is needed
    The fields to edit depend on the current task. Users can now change them
    without leaving the module and without User TSconfig maintained by
    administrators.

No side effects on other modules
    Version 1.x replaced the :php:`UriBuilder` of the entire backend with an
    XCLASS to change the links of a single module. Version 2 replaces it only in
    the :guilabel:`Localization Overview`, see :ref:`developer-di`.

Native TYPO3 features
    The dialog uses the form of the TYPO3 column selector, and the selection is
    stored in the module data of the backend user. There is no configuration
    left to maintain, and TYPO3 v13 and v14 share the same code.

..  _upgrade-breaking-changes:

Breaking changes
================

*   TYPO3 13.4 LTS (13.4.18 or higher) or 14.3 LTS and PHP 8.2 or higher are
    required. TYPO3 12.4 and PHP 8.1 are no longer supported.
*   Field selections of version 1.x are not migrated.
*   Administrators can no longer define the fields for users or groups.
*   The following settings are removed:

    *   the field selection in the :guilabel:`User Settings`
    *   the extension configuration `enableUserSettings`
    *   the User TSconfig options `tx_l10ntableextended.replaceColumnsList` and
        `tx_l10ntableextended.columnsUrlParameter`, including the User TSconfig
        file of the extension

*   The XCLASS
    :php:`\ErHaWeb\L10ntableExtended\Xclass\UriBuilder` is removed.

..  _upgrade-steps:

Upgrade steps
=============

#.  Update the extension in the Extension Manager or with Composer:

    ..  code-block:: bash

        composer require erhaweb/l10ntable-extended:^2.0

#.  Flush all caches.

#.  Remove settings that are no longer used from your project, if there are any:
    `tx_l10ntableextended` in the User TSconfig and
    `$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['l10ntable_extended']` in
    :file:`config/system/settings.php`.

#.  Open the :guilabel:`Localization Overview` and select the fields once, see
    :ref:`usage-field-selector`. Every backend user does this individually.

Until a user has selected fields, the default fields of TYPO3 are used. Version
2 neither reads nor deletes the user settings stored by version 1.x.
