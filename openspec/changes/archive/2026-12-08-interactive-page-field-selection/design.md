# Design

## Context

Motivation: see proposal.md. Verified against the TYPO3 sources of v13.4.18, v13.4.41, v14.3.0 and v14.3.13:

| Aspect | v13.4 | v14.3 |
|---|---|---|
| `TranslationStatusController` | extends `InfoModuleController`, `UriBuilder` in the constructor | `readonly`, `UriBuilder` in the constructor |
| Bulk edit links | `record_edit`, `edit[pages][<uids>]`, `columnsOnly[pages][]` | same, plus `module=<identifier>` |
| Core default fields | default language `title,nav_title,l18n_cfg,hidden`; translations `title,nav_title,hidden` | same |
| Column selector template | `ColumnSelector.html` | `ColumnSelector.fluid.html`, same variables, field names and `t3js-*` hooks |
| TCA Schema API | stable since v13 LTS | public API |
| Labels in JavaScript | `TYPO3.lang` or attributes | also `~labels/` modules |
| Modal content that loads slower than the fade-in | requested twice, callback runs twice on the same form | requested once |
| Opening the dialog with an expired session | login page as dialog content | Core error message in the dialog |

Further verified facts (both versions):

- `EditDocumentController` ignores an **empty** `columnsOnly[pages]` and then renders the full form.
- With a non-empty `columnsOnly[pages]`, `ListOfFieldsContainer` is used. It drops fields that are not in the form of the
  record type; `SingleFieldContainer` drops `exclude` fields without permission, `TCEFORM.*.disabled` fields, unmet
  display conditions and `l10n_mode = exclude` fields of translations. If nothing remains, the record is shown without
  fields; the list is never widened. `NoFieldsToRenderException` is only thrown for full forms.
- `column-selector-button.js` always posts to `TYPO3.settings.ajaxUrls.show_columns`, which stores into
  `list/displayFields[<table>]` without validation. `PageRenderer` assigns `ajaxUrls` while rendering and overwrites
  earlier values, so the route cannot be changed through an API. There is no extension point for an additional button.
- The depth and language selectors of the module submit a POST form. `location.reload()` would repeat that request.
- The route option `inheritAccessFromModule` lets Core answer requests without module access with HTTP 403. All
  non-public backend routes, including AJAX routes, require a valid route token. The option exists since v13.4.18
  (TYPO3-CORE-SA-2025-021), which is therefore the minimum version.
- `getModuleData()` returns `null` without entry and otherwise exactly the value passed to `pushModuleData()`.
- When a translation is saved, `DataMapProcessor` synchronizes independent of `columnsOnly`: `l10n_mode = exclude` and
  the state `parent` from the translation parent (`l10n_parent`), the state `source` from the translation source
  (`l10n_source`). Both can be different records. The state `custom` keeps the own value.

## Goals / Non-Goals

**Goals:** as little own code as possible: choose the fields, store them, apply them to the existing links. One code
base for v13.4/v14.3, no global overrides, behavior of Core wherever Core has one.

**Non-Goals:** any change of other modules; presets; ordering of selected fields; predicting what FormEngine shows for
a record (page type, `columnsOverrides`, display conditions, Page TSconfig, language, workspace); displaying the
selection outside the dialog; recovery or retry after failed requests.

## Decisions

### D1 Scoped `UriBuilder` subtype via dependency injection
`Configuration/Services.yaml` re-declares `TranslationStatusController` with the type `UriBuilder` bound to
`LocalizationOverviewUriBuilder`; every other consumer keeps the Core service. The subtype replaces an existing,
non-empty `columnsOnly[pages]` of `record_edit` links (= the bulk edit actions) if the user has a usable individual
selection. Everything else is passed on unchanged. Inheritance is required because the controller expects the class
`UriBuilder`; `PageFieldSelection` is injected via an `inject*()` method so the Core constructor is not overridden
(14.3.13 extended it).
Alternatives: XCLASS, controller subclassing, middleware or HTML manipulation — all rejected.

### D2 Core column selector form, own script
The controller renders the Core template `ColumnSelector` of EXT:backend, so each TYPO3 version shows its own markup,
labels and icons. One hidden input, associated with the form by its `form` attribute, carries the reset state (D5).
The JavaScript component of Core (`ColumnSelectorButton`) cannot be reused directly (see Context). Redirecting
`ajaxUrls`, overriding its private methods or intercepting its events would be monkey patching. A small ES module
therefore opens the modal with the Core modal API and provides the search, the three bulk actions on visible fields, the
reset and the request. The doc header button is a `GenericButton` like "Show columns" and passes the labels as
attributes, like Core does for this button in both versions; `~labels/` modules do not exist in v13. The form is
initialized with the first `modal-loaded` event only, because of the repeated request in v13.

The module is written in strict TypeScript and delivered as minified JavaScript, like the Core modules. `tsc` only
checks the types, esbuild generates the file directly from the source, without bundling. No runtime dependency, no
copies of Core types: `tsc` generates the declarations of TYPO3 v13 and v14 from the pinned package
`typo3-typescript-sources`, an unofficial but unchanged copy of the Core sources (compared with the tags v13.4.40 and
v14.3.12). The check covers null values, the Core modal, notification and AJAX API of both versions and the
route names. Selectors and event names are covered by functional and browser tests. Alternative: JSDoc with `checkJs` -
needs the same types and dependencies, but is more verbose and further away from Core.

### D3 Offered fields
All fields of the TCA schema of `pages` minus technical fields, `none`, `passthrough` and `readOnly` fields and `exclude`
fields without permission. Technical are the fields of the schema capabilities `Language` (language, origin pointer,
source and diff source), `CreatedAt`, `UpdatedAt`, `SortByField`, `SoftDelete` and `AncestorReferenceField`; no field
names are hard-coded. Order of the TCA. The same list is the allowlist for submitted and stored fields.
Alternative: `BackendUtility::getAllowedFieldsForTable()` — rejected, it is internal, differs between v13 and v14 and adds
fields without TCA column that have to be removed again.

### D4 Persistence in backend user module data
Key `l10ntable_extended/web_info_translations`, `getModuleData()` / `pushModuleData()`. There are two states: a list with
at least one valid field is the individual selection, everything else (no entry, `[]`, only invalid fields) means "keep
the Core links". Reading never writes. A stored selection without any valid field is not deleted, so it applies again
once its fields are available again. Offered fields and storage share the class `PageFieldSelection`: controller and
`UriBuilder` need both, because a stored list is only usable after validation.

### D5 Reset to default
The hidden input `reset` is `1` while the TYPO3 default applies: initially without usable selection, and after "Reset
to default", which also checks the default fields. Every checkbox change empties it. "Update" with `reset=1` stores an
empty list, otherwise the checked fields. No comparison of selections.

### D6 No migration of version 1.x
The 1.x user setting and User TSconfig are neither evaluated nor changed, and there is no upgrade wizard. Selecting the
fields once again takes a user a few seconds; a migration would have to be implemented, secured and maintained.

### D7 Endpoints and errors
AJAX routes `l10ntable_extended_field_selector` (GET) and `l10ntable_extended_field_selector_update` (POST only), both
with route token and `inheritAccessFromModule: web_info_translations`. The controller checks `tables_modify` for
`pages` (HTTP 403). An update without valid field answers `success: false`. The dialog prevents it: "Update" has the
native `disabled` property while no field is checked and no reset is pending, which also blocks submitting with "Enter".
While saving, the form is `inert` and "Reset" and "Update" are disabled. On success the script opens the current module
URL again (GET), otherwise it shows an error notification; the dialog is closed in both cases. If the loaded content has
no form (login page in v13), the dialog is closed and the module is opened again, so TYPO3 shows its login.

### D8 Non-translatable and unavailable fields
All language columns get the same field list; the extension does not detect languages, workspaces or record types.
FormEngine leaves `l18n_cfg` and other `l10n_mode = exclude` fields out of translations. If only such fields are
selected, translation forms show the records without fields, which is harmless and never unrestricted; no own
protection is needed. Synchronized fields are not filtered either: the state differs per record, and translatable
properties of synchronized relations (for example file references) stay editable. Functional tests open and save the
generated links to verify this.

### D9 Labels
Own labels exist only where "fields" replaces "columns", for the reset and for the error notification. Only the English
source file `locallang_be.xlf` is shipped. All translations are maintained in Crowdin and delivered with the language
packs of TYPO3, like for TYPO3 Core.

## Risks / Trade-offs

- **`TranslationStatusController` is not part of the public Core API.** The binding depends only on the type
  `UriBuilder`, not on names, order or number of the constructor arguments, the class hierarchy, the default fields or
  the other link parameters. The different controllers of v13 and v14 therefore need no version-specific code. Changes
  to the service configuration or the generation of the links may require adjustments; a constructor without `UriBuilder`
  prevents the compilation of the DI container. Covered by functional tests, no precautionary code.
- **The template `ColumnSelector` is internal.** Functional tests check the hooks the script relies on in both versions.
  A copy would have to follow Core anyway.
- **Offered fields that a record does not show.** Intended, see Non-Goals.

## Migration Plan

Update the extension (2.0.0), flush caches, remove obsolete 1.x configuration if present, select the fields once. No
database schema change. Rollback: reinstall 1.x; it ignores the module data of 2.x and still finds its user setting.
