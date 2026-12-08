# Tasks

## 1. Baseline, cleanup and test tooling

- [x] 1.1 Set requirements to TYPO3 `^13.4.18 || ^14.3` (core, backend, info) and PHP `^8.2` in `composer.json` and `ext_emconf.php`; verify with `composer validate`
- [x] 1.2 Remove XCLASS, `ItemsProcFunc`, `ext_tables.php`, `ext_conf_template.txt`, `Configuration/user.tsconfig` and their labels; verify `grep -r "Xclass\|enableUserSettings\|columnsUrlParameter\|ItemsProcFunc" Classes Configuration` finds nothing
- [x] 1.3 Add extension-local test tooling (`Build/` with runTests.sh, PHPUnit config, PHPStan, PHP-CS-Fixer); verify `Build/Scripts/runTests.sh -s composerInstall -t 13` and `-t 14` succeed

## 2. Field selection core

- [x] 2.1 `PageFieldSelection`: offered fields from the TCA Schema API minus technical, non-editable and inaccessible fields (design D3); verify functional tests with custom TCA and renamed `ctrl` fields on v13 and v14
- [x] 2.2 `PageFieldSelection`: per-user storage, validation on read, no write on read, 1.x configuration ignored and kept (design D4, D6); verify functional tests, including no interference with `list/displayFields`

## 3. Field selector

- [x] 3.1 AJAX routes with inherited module access and controller rendering the Core template `ColumnSelector` (design D2, D7); verify functional tests for success, reset, rejected selections, missing access and the template hooks used by the script
- [x] 3.2 Doc header action and ES module with search, bulk actions, reset and update, "Update" disabled without selected field (design D2, D5, D7); verify in the browser on v13 and v14
- [x] 3.3 TypeScript source checked against TYPO3 v13 and v14, minified JavaScript under version control (design D2); verify `Build/Scripts/runTests.sh -s checkJs`
- [x] 3.4 English source labels, translations left to the language packs (design D9); verify functional test of the button and dialog labels

## 4. Localization Overview integration

- [x] 4.1 `LocalizationOverviewUriBuilder` bound to the `TranslationStatusController` replaces existing restrictions only (design D1); verify functional tests rendering the controller without, with and with an invalid selection, in live and in a workspace
- [x] 4.2 Leave unavailable fields to FormEngine (design D8); verify functional tests that open and save the generated links in `EditDocumentController`, including a selection of `l18n_cfg` only, `defaultAsReadonly`, all synchronization states and synchronized file references

## 5. Documentation and CI

- [x] 5.1 English and German manual with the same pages and anchors, README, new name; verify `Build/Scripts/runTests.sh -s renderDocs`
- [x] 5.2 Screenshots of the Localization Overview, the dialog and the resulting form in English and German; verify visually
- [x] 5.3 GitHub Actions workflow for composer validation, lint, documentation, CGL, PHPStan and functional tests on TYPO3 13 and 14 plus `openspec validate --strict`; verify the same commands pass locally

## 6. Final verification

- [x] 6.1 Full local QA on TYPO3 13.4 and 14.3; record versions and results
  - TYPO3 13.4.41 and 14.3.13 with PHP 8.2, 8.3, 8.4, 8.5 and 8.6: 33 functional tests each, PHPStan and CGL without
    findings; composer validate, lint, `checkJs`, `artefact`, `openspec validate --strict` and the rendering of both
    manuals passed
  - Minimum versions 13.4.18 and 14.3.0 with PHP 8.2: 33 functional tests each. 13.4.18 needs testing framework 9.3,
    14.3.0 reports a deprecation inside the Core editing form that is fixed in 14.3.13
- [x] 6.2 Browser verification on v13 and v14; record browsers and results
  - Chromium, Firefox and WebKit on 13.4.41 and 14.3.13: loading phase, disabled "Update", keyboard, search, bulk actions,
    reset, cancel, slow, failed and rejected requests, expired session, editing a translation, editor permissions. German
    labels with a simulated language pack in Chromium. In TYPO3 v13 with WebKit, "Escape" does not clear the search field,
    exactly like in the Core column selector
- [x] 6.3 Final review: specs, design, tasks, implementation, tests and documentation are consistent
