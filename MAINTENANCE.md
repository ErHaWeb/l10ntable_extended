# Maintenance

## Release process

This section is the maintainer runbook for publishing `l10ntable_extended`
releases to TER.

Publishing to TER is automated with `.github/workflows/publish-ter.yml` and the
official TYPO3 Tailor CLI. Packagist reads new tags from GitHub on its own.
The repository webhook `https://docs-hook.typo3.org` makes docs.typo3.org render
the manuals after every push to `main` and for every release tag.

### Required repository secret

Add the repository secret `TYPO3_API_TOKEN` with the scopes
`extension:read,extension:write` and restrict it to `l10ntable_extended`. Never
reuse the token of another extension.

### Standard release flow

1. Complete the development. Update `README.md` and both manuals if supported
   versions or other documented information have changed.
2. Run the quality checks, see `Build/Scripts/runTests.sh -h`. CI must pass.
3. Commit all changes. The history must be final from now on, because the
   changelog contains commit hashes.
4. Set the version in
   - `ext_emconf.php`
   - `composer.json` (`extra.typo3/cms.version`)
   - `Documentation/guides.xml` and
     `Documentation/Localization.de_DE/guides.xml` (`release` and `version`)
5. Create the changelog page `x-y-z.rst` in `Documentation/Changelog/` and
   `Documentation/Localization.de_DE/Changelog/` and add it to both
   `Changelog/Index.rst`. Describe breaking changes and upgrade steps in the
   language of the manual. The heading contains the release date.
6. Generate the list of changes for both pages. Run this command before the
   release commit and the new tag exist:

   ```bash
   git log $(git describe --tags --abbrev=0)..HEAD --abbrev-commit --pretty='%ad %s (Commit %h by %an)' --date=short
   ```

   Every changelog page contains exactly this command.
7. Commit the changes of steps 4 to 6, and nothing else, as release commit:

   ```text
   [TASK] Release of x.y.z
   ```

   This subject is binding for all releases.
8. Tag the release commit as `x.y.z` without a `v` prefix. It must be on `main`
   and must not be a merge commit, otherwise the upload comment is incomplete.
9. Push commit and tag together, because the workflow uses its scripts from
   `main`:

   ```bash
   git push --atomic origin main x.y.z
   ```

10. Check the workflow run and the new version in TER.

The workflow compares the generated JavaScript with its TypeScript source and
validates tag, version markers, changelog pages and license. The TER upload
comment consists of the commit subjects since the previous release tag, without
the release commit. The workflow then creates the TER artefact, verifies its
content and publishes it. No runtime files are generated in this process.

### Manual publication of an existing tag

If a tag has not been published yet, start the workflow manually from `main` and
provide the tag name in the `version` input:

```bash
gh workflow run publish-ter.yml --ref main -f version=2.0.0
```

This works for 2.0.0 and later. Older tags lack the validated files; all of them
are already available in TER.

Only one workflow run per release version is allowed at a time. Parallel runs
for the same tag are serialized by the workflow `concurrency` group.

### Manual dry run for an existing tag

With `dry_run=true`, the workflow uploads the verified TER artefact as a GitHub
Actions artefact. It needs no token and does not contact TER:

```bash
gh workflow run publish-ter.yml --ref main -f version=2.0.0 -f dry_run=true
```

### Local artefact verification

Create and verify the TER artefact of the working directory. No tag is required:

```bash
Build/Scripts/runTests.sh -s artefact
```

Validate a local tag that is checked out and show its TER upload comment:

```bash
Build/Scripts/prepareTerPublish.sh 2.0.0
```

### Failed publications

- Temporary failure, for example of TER or because of a missing token: fix the
  cause and publish the existing tag manually.
- Error in the release itself: publish a new patch version. Never move or reuse
  a tag that has been pushed, Packagist may already have delivered it.
- Versions that exist in TER cannot be replaced. The workflow refuses to publish
  them again.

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
  Without the file, version and constraints are no longer maintained twice. The
  Tailor version in use can already publish without it. Also remove the checks
  and other references in `Build/` and the entry in the release flow.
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
