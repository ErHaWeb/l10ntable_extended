..  _developer:

=========
Developer
=========

..  _developer-architecture:

Architecture
============

The extension stores a list of page fields per backend user and applies it to
the edit links of the :guilabel:`Localization Overview`. Displaying, validating
and saving the records is left to FormEngine and DataHandler.

:file:`Classes/EventListener/LocalizationOverviewIntegration.php`
    Adds the button :guilabel:`Select fields` to the doc header, using the
    PSR-14 event :php:`ModifyInfoModuleContentEvent`.

:file:`Build/Sources/TypeScript/field-selector.ts`
    Opens the dialog and handles search, bulk actions, reset and saving. The
    JavaScript component of the Core column selector
    (:js:`ColumnSelectorButton`) cannot be reused directly because its storage
    is tied to the :guilabel:`Records` module and it does not support resetting
    to the default fields. This only applies to the JavaScript component, the
    Core template of the dialog is reused. See also
    :ref:`developer-javascript`.

:file:`Classes/Controller/FieldSelectorController.php`
    Renders the Core template `ColumnSelector` (`GET`) and stores the selection
    (`POST`). TYPO3 checks the route token and, with the route option
    `inheritAccessFromModule`, the access to the module. The controller checks
    the permission to modify :sql:`pages`.

:file:`Classes/Service/PageFieldSelection.php`
    Determines the :ref:`available fields <usage-offered-fields>` with the TCA
    Schema API. Submitted and stored selections are validated against them. The
    selection is stored in the module data of the backend user
    (:sql:`be_users.uc`) with the key
    `l10ntable_extended/web_info_translations`. A missing entry and an empty
    list both mean that the default fields of TYPO3 are used.

:file:`Classes/Routing/LocalizationOverviewUriBuilder.php`
    Replaces the `columnsOnly` restriction of the edit links if the user has
    selected fields. It never creates an empty restriction, because this would
    open the complete editing form.

..  _developer-javascript:

JavaScript build
================

TYPO3 v13 and v14 share one TypeScript implementation. The file
:file:`Resources/Public/JavaScript/field-selector.js` is generated from it, is
under version control and must not be edited directly.

`Build/Scripts/runTests.sh -s buildJs`
    Checks the types strictly against the sources of both TYPO3 versions and
    generates the minified JavaScript.

`Build/Scripts/runTests.sh -s checkJs`
    Runs the same build, but only compares the result with the file under
    version control.

The TYPO3 sources come from the npm package `typo3-typescript-sources`, an
unofficial copy of the TypeScript files of TYPO3 Core. All Node.js dependencies
are only used for development. Installing and using the extension requires
neither Node.js nor a build.

..  _developer-di:

Dependencies on TYPO3 internals
===============================

:php:`\TYPO3\CMS\Info\Controller\TranslationStatusController`
    :file:`Configuration/Services.yaml` injects the
    :php:`LocalizationOverviewUriBuilder` exclusively into this controller. All
    other services continue to use TYPO3's :php:`UriBuilder`.

    As the controller is not part of the public Core API, changes to its service
    configuration or the generation of editing links may require adjustments to
    the extension. Incompatible changes to its dependency injection may also
    affect the compilation of the DI container.

Template `ColumnSelector` of EXT:backend
    The dialog renders this internal Core template. Changes to its form may
    require adjustments to the dialog.

Compatibility with TYPO3 v13 and v14 is verified by functional tests.
