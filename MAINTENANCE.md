# Maintenance

## Future modernization

This section collects findings for a later change of the supported TYPO3
versions. It is neither a plan nor a commitment to support TYPO3 v15. Add an
entry only if it has a concrete benefit for this extension.

### Dropping TYPO3 v13 support

TYPO3 v14.3 already provides everything listed here, TYPO3 v13 does not. Points
that still need a check say so.

- **Translation domains:** The label references in
  `LocalizationOverviewIntegration` can use `l10ntable_extended.be`, `core.core`
  and `backend.column_selector` instead of `LLL:EXT:` paths. The domain follows
  from the file name `locallang_be.xlf`, which stays unchanged.
  ([Feature #93334](https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/14.0/Feature-93334-TranslationDomainMapping.html))
- **Labels in JavaScript:** `field-selector.ts` can import its labels from
  `~labels/l10ntable_extended.be` and the Core domains. The button then no
  longer has to pass them as `data-*` attributes.
  ([Feature #108941](https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/14.2/Feature-108941-ProvideLanguageLabelsAsVirtualJavaScriptModules.html))
- **Expired session:** TYPO3 v13 answers AJAX requests with the login page, v14
  with HTTP 401. The module reload for a dialog without form in
  `field-selector.ts` can be removed.
- **Repeated request:** The modal of TYPO3 v13 requests slowly loading content
  twice, so `field-selector.ts` only handles the first `modal-loaded` event.
  Check in the browser whether this is still needed.
- **Button creation:** `ComponentFactory::createGenericButton()` can replace
  `GeneralUtility::makeInstance()` in `LocalizationOverviewIntegration`.
  ([Feature #107823](https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/14.0/Feature-107823-ComponentFactoryForBackendComponents.html))
- **`ext_emconf.php`:** Only TYPO3 v13 in classic mode needs this file. TYPO3
  v14 reads `composer.json`, which already contains the required metadata.
  Without the file, version and constraints are no longer maintained twice.
  Publishing without it requires TYPO3 Tailor 2.1.0 or higher; the release
  scripts and the release flow have to be adjusted.
  ([Feature #108345](https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/14.2/Feature-108345-No-ext-em-conf-in-classic-mode.html),
  [Tailor #110](https://github.com/TYPO3/tailor/pull/110))
- **XLIFF 2.0:** Supported, but do not convert `locallang_be.xlf` yet. According
  to the TYPO3 documentation, converting existing files hides their translations
  in Crowdin, and the Localization Team recommends XLIFF 2.x only for new
  extensions. Check this again before converting. The file name stays unchanged.
  ([Migration to XLIFF 2.x](https://docs.typo3.org/permalink/t3coreapi:xliff-migration))

### TypeScript declarations

The build generates the type declarations of TYPO3 from the unofficial package
`typo3-typescript-sources`, because TYPO3 does not publish any. An unfinished
Core patch proposes official declarations. If they become available, they can
replace the package and `Build/tsconfig.typo3.json`.
([Issue #107573](https://forge.typo3.org/issues/107573),
[patch 90853](https://review.typo3.org/c/Packages/TYPO3.CMS/+/90853))

### Future Core integration

The long-term goal is a field selection in the Localization Overview of TYPO3
Core. This is an idea, not a planned Core feature. As of December 2026, the
development version of TYPO3 v15 has no extension point that would simplify the
extension.

**Simplifying the extension:** Check new TYPO3 versions for public alternatives
to these parts:

- `LocalizationOverviewUriBuilder` and its binding to the
  `TranslationStatusController` in `Configuration/Services.yaml`. They only
  exist because the field restriction of the editing links cannot be changed
  otherwise.
- `field-selector.ts`. The column selector of TYPO3 cannot be reused directly:
  its script always saves the columns of the Records module and cannot return to
  the default fields.

**Replacing the extension:** TYPO3 Core could generalize its column selector for
fields to edit, with a separate user preference. A native solution takes
precedence over maintaining a redundant extension. Before supporting TYPO3 v15,
check whether the extension is still needed.
