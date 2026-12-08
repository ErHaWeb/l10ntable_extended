# extension-integration Specification

## Purpose
Requirements that only exist because an extension provides the field selection. A native integration into TYPO3 Core
would make them obsolete; the other specifications would still apply.

## Requirements

### Requirement: Limited to the Localization Overview
The extension SHALL only change the Localization Overview. All other backend modules and Page TSconfig SHALL stay exactly
as without the extension. All services except the controller of the Localization Overview SHALL keep the `UriBuilder` of
TYPO3 Core.

#### Scenario: Other modules
- **WHEN** the user opens the Pagetree Overview or any other backend module
- **THEN** no field selector action is shown, and the module has the same content, actions and links as without the extension

#### Scenario: Page TSconfig
- **WHEN** the Page TSconfig of a page is built with the extension installed
- **THEN** it contains no configuration added by the extension

### Requirement: Storage in module data
The selection SHALL be stored in the native module data of the backend user with the key
`l10ntable_extended/web_info_translations`.

#### Scenario: Stored selection
- **WHEN** the user updates the selection
- **THEN** the field names are stored with this key, and no database schema change is required

### Requirement: No evaluation of the 1.x configuration
The extension SHALL neither evaluate nor change the configuration of version 1.x: User TSconfig `tx_l10ntableextended.*`,
the extension configuration `enableUserSettings` and the user setting `tx_l10ntableextended_replaceColumnsList`.

#### Scenario: Existing 1.x configuration
- **WHEN** a user with a 1.x user setting and 1.x User TSconfig opens the Localization Overview after the update
- **THEN** the TYPO3 default applies, and the 1.x user setting is kept unchanged

### Requirement: Translations from language packs
The extension SHALL only ship the English labels. Translations SHALL be provided by the language packs of TYPO3.

#### Scenario: Language pack without the labels
- **WHEN** the language pack of the backend language does not contain the labels of the extension
- **THEN** the English labels are shown
