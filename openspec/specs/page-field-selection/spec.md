# page-field-selection Specification

## Purpose
Lets backend users interactively choose which page properties (`pages` fields) the language specific multi-record
editing actions of the Localization Overview open, stored per user, without any project specific configuration.

## Requirements

### Requirement: Field selector availability
The system SHALL provide a "Select fields" action in the doc header of the Localization Overview when the user has
access to the module and the selected page and may modify the `pages` table. It SHALL NOT require any configuration.

#### Scenario: Action shown without configuration
- **WHEN** a backend user with modify permission for `pages` opens the Localization Overview for an accessible page
- **THEN** a "Select fields" action with the icon of the Core "Show columns" action is shown in the doc header

#### Scenario: Action hidden without edit permission
- **WHEN** the user lacks modify permission for `pages`, has no access to the page or no page is selected
- **THEN** no "Select fields" action is shown

### Requirement: Offered fields
The field selector SHALL offer the `pages` fields that TYPO3 Core allows for the current user and that have an editable
TCA column, in TCA order, with the localized label and the field name. Technical fields SHALL be identified by the TCA
`ctrl` configuration, not by fixed field names. Page types, display conditions, `columnsOverrides`, `l10n_mode` and Page
TSconfig SHALL NOT influence the offered fields.

#### Scenario: Custom TCA field offered
- **WHEN** an extension adds an editable column to the TCA of `pages`
- **THEN** that column is offered with its localized label

#### Scenario: Technical fields not offered
- **WHEN** the selector is opened
- **THEN** fields without TCA column (for example `uid`, `pid` and `t3ver_*`) and the fields configured in `ctrl` as `tstamp`, `crdate`, `sortby`, `delete`, `origUid`, `languageField`, `transOrigPointerField`, `translationSource` or `transOrigDiffSourceField` are not offered, also if the installation uses other field names

#### Scenario: Other ctrl fields
- **WHEN** a field is configured in `ctrl` as label, type, description, edit lock or enable column
- **THEN** it is offered like any other field

#### Scenario: Non-editable and inaccessible fields
- **WHEN** a field is of type `none` or `passthrough`, is `readOnly` in its column configuration, or is an `exclude` field the non-admin user has no permission for
- **THEN** the field is not offered

### Requirement: Dialog of the Core column selector
The field selector SHALL open in a medium native TYPO3 modal titled "Select fields to edit" and show the form of the
Core column selector of the running TYPO3 version: search field, "Check all", "Uncheck all", "Toggle selection" and the
fields as checkboxes. The footer SHALL offer "Cancel", "Reset to default" and "Update".

#### Scenario: Search
- **WHEN** the user enters a search term
- **THEN** only fields whose label or field name contains the term are visible; "Escape" in the non-empty search field clears it and does not close the dialog

#### Scenario: Bulk actions affect visible fields only
- **WHEN** the user searches and uses "Check all", "Uncheck all" or "Toggle selection"
- **THEN** only the visible fields change

#### Scenario: Bulk actions without effect
- **WHEN** all visible fields are checked, or none is
- **THEN** "Check all", respectively "Uncheck all", is shown disabled like in the Core column selector

### Requirement: Updating the selection
Changes in the dialog, including "Reset to default", SHALL only be stored by "Update". "Cancel" and closing the dialog
SHALL discard them.

#### Scenario: Cancel after reset
- **WHEN** the user clicks "Reset to default" and then "Cancel"
- **THEN** the stored selection is unchanged

#### Scenario: Update after reset
- **WHEN** the user clicks "Reset to default" and then "Update"
- **THEN** an empty list replaces the individual selection, without storing the default fields as an individual selection

#### Scenario: Change after reset
- **WHEN** the user clicks "Reset to default", changes a checkbox and clicks "Update"
- **THEN** the checked fields are stored as individual selection, even if they equal the default fields

#### Scenario: No field selected
- **WHEN** no field is checked, independent of the search, and no reset is pending
- **THEN** "Update" is disabled and the form cannot be submitted by keyboard; checking a field or "Reset to default" enables it again

#### Scenario: Successful update
- **WHEN** the selection was stored
- **THEN** the dialog is closed and the module is reloaded with its current context

#### Scenario: Failed update
- **WHEN** the request fails or the selection is rejected
- **THEN** an error notification is shown and the dialog is closed, like in the Core column selector

#### Scenario: Double submission
- **WHEN** the user clicks "Update" repeatedly or tries to change the selection while the request is running
- **THEN** only one request is sent and the selection stays as submitted

#### Scenario: Session expired before opening
- **WHEN** the session has expired and the user clicks "Select fields"
- **THEN** no unusable form is shown, but the login or the native error message of TYPO3

### Requirement: Persisting the selection
"Update" SHALL store the selection for the current backend user and reload the module. It SHALL survive reloads and new
logins and SHALL NOT affect other users or the column selection of the Records module (List in v13). A missing entry and
an empty list SHALL both mean the TYPO3 default. Reading the selection SHALL NOT write anything.

#### Scenario: First visit
- **WHEN** a user without stored entry opens the Localization Overview and the dialog
- **THEN** the TYPO3 default applies and no entry is stored

#### Scenario: Selection restored after reload
- **WHEN** the user updates the selection and later reloads the module or logs in again
- **THEN** the same fields are checked and used

#### Scenario: Other users unaffected
- **WHEN** user A updates the selection
- **THEN** user B still sees their own (or the default) selection

#### Scenario: Records module unaffected
- **WHEN** the user changes the field selection in the Localization Overview
- **THEN** the selected columns and the edit links of the Records module are unchanged

### Requirement: Server-side validation
The offered fields SHALL be the allowlist for every submitted and stored selection: duplicates and fields that are not
offered are dropped. Submitting an individual selection without valid field SHALL be rejected and SHALL NOT change the
stored selection, also if the dialog is bypassed.

#### Scenario: Invalid fields removed
- **WHEN** a request submits `title,title,unknown_field,"x;y"`
- **THEN** only `title` is stored

#### Scenario: Empty selection rejected
- **WHEN** a request submits no valid field and no reset
- **THEN** the response reports no success and the stored selection is unchanged

#### Scenario: Stored selection completely invalid
- **WHEN** all stored fields were removed from the TCA or the user lost the permission to edit them
- **THEN** the edit actions are the unchanged Core actions and the dialog shows the TYPO3 default; the stored selection is kept until the next update

### Requirement: Native permissions and editing stay authoritative
The selection SHALL NOT grant any permission. Table, field, page, language, mount and workspace permissions as well as
type-specific field availability, display conditions, `TCEFORM` settings and translation behavior SHALL be enforced by
TYPO3's native record editing exactly as without a selection.

#### Scenario: Field not available for a record
- **WHEN** a selected field is not part of the form of a listed page's type or is disabled by the Page TSconfig of that page
- **THEN** the editing form omits that field for that page

### Requirement: Secure endpoints
Reading and storing the selection SHALL only be possible through backend routes that require an authenticated backend
user, a valid route token, access to the Localization Overview and modify permission for `pages`. Storing SHALL only
accept POST requests. All output SHALL be HTML-escaped.

#### Scenario: Request without valid token
- **WHEN** an endpoint is called without a valid route token
- **THEN** the request is rejected and nothing is stored

#### Scenario: Missing module access or permission
- **WHEN** an endpoint is called by a user without access to the Localization Overview or without modify permission for `pages`
- **THEN** the request is rejected with HTTP 403 and nothing is stored
