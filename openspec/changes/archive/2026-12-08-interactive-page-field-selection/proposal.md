# Proposal

## Why

EXT:l10ntable_extended lets editors edit configurable page properties of many pages in one language from the Info
module's Localization Overview. In version 1.x the fields are a *global* user setting (User TSconfig
`tx_l10ntableextended.replaceColumnsList` and an optional User Settings field) enforced by a global XCLASS of the
backend `UriBuilder`. Which page properties an editor wants to edit is, however, a *contextual* editorial decision that
changes from task to task. The XCLASS affects every backend URL, the User Settings registration breaks with the TCA
based User Settings of TYPO3 v14.2+, and the extension does not support TYPO3 v14 at all.

## What Changes

- Add a field selector to the Localization Overview (`web_info_translations`): doc header action "Select fields" and
  modal "Select fields to edit" with the form of the Core column selector (search, "Check all", "Uncheck all", "Toggle
  selection") plus "Reset to default"; "Cancel" discards, "Update" stores and is disabled without
  selected field. It offers the `pages` fields the user may edit according to TCA and permissions and stores the
  selection per backend user in module data. Zero configuration: install and use.
- The per-language "Edit all page properties" actions of the Localization Overview open the selected fields. Without a
  usable individual selection the Core links stay unchanged. FormEngine alone decides which of the selected fields a
  record shows.
- Replace the global `UriBuilder` XCLASS by a `UriBuilder` subtype injected only into the Localization Overview
  controller via dependency injection; all other integration uses public PSR-14 events.
- Support TYPO3 v13.4 LTS and v14.3 LTS with one code base; drop TYPO3 v12.
- **BREAKING** Remove User TSconfig `tx_l10ntableextended.replaceColumnsList` and `tx_l10ntableextended.columnsUrlParameter`,
  the extension configuration `enableUserSettings`, the User Settings field `tx_l10ntableextended_replaceColumnsList`
  and the shipped `Configuration/user.tsconfig`. Existing values are neither migrated nor deleted: the effort for a
  one-time migration is out of proportion, users select their fields once again.
- **BREAKING** Raise requirements to TYPO3 `^13.4.18 || ^14.3` and PHP `^8.2`.
- Rename the extension from "Extended Localization Table" to "Extended Localization Overview", the term used in the
  TYPO3 backend.
- Provide the manual in English and German. Translations of the labels come from the language packs of TYPO3.

## Capabilities

### New Capabilities

- `page-field-selection`: interactive selection of the page fields to edit, including offered fields, validation,
  per-user persistence and secure endpoints.
- `localization-overview-bulk-editing`: applying the selection to the language specific bulk edit actions of the
  Localization Overview.
- `extension-integration`: requirements that only exist because an extension provides the feature. A native Core
  integration could be based on the other two capabilities.

### Modified Capabilities

_None — no specifications exist yet._

## Impact

- Code: removes `Classes/Xclass/UriBuilder.php`, `Classes/UserFunctions/ItemsProcFunc.php`, `ext_tables.php`,
  `ext_conf_template.txt`, `Configuration/user.tsconfig`; adds four classes (listener, controller, field
  selection, scoped `UriBuilder`), DI configuration, two AJAX routes and one small ES module written in TypeScript. No
  own Fluid template.
- Backend: only the Localization Overview changes. The Pagetree Overview, the Records module (List in v13) and its column
  selection (`list/displayFields`), field groups and Page TSconfig stay untouched.
- Configuration: no extension configuration and no TSconfig required anymore.
- Compatibility: new major version 2.0.0. Composer package name, extension key, PHP namespace and repository stay
  unchanged.
- Tooling: adds functional tests, static analysis, the TypeScript build and a CI matrix for TYPO3 13/14.
