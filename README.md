<img src="Resources/Public/Icons/Extension.svg" alt="" width="64" height="64" align="right">

# Extended Localization Overview

[![CI](https://github.com/ErHaWeb/l10ntable_extended/actions/workflows/ci.yml/badge.svg)](https://github.com/ErHaWeb/l10ntable_extended/actions/workflows/ci.yml)
[![Packagist Version](https://img.shields.io/packagist/v/erhaweb/l10ntable-extended.svg?label=Packagist)](https://packagist.org/packages/erhaweb/l10ntable-extended)
[![License](https://img.shields.io/packagist/l/erhaweb/l10ntable-extended.svg)](LICENSE.txt)
[![TYPO3](https://img.shields.io/badge/TYPO3-v13%20%7C%20v14-ff8700.svg?logo=typo3&logoColor=white)](https://docs.typo3.org/p/erhaweb/l10ntable-extended/main/en-us/Introduction/)

TYPO3's Localization Overview can open the page properties of all listed pages
of a language in one editing form, but only with a fixed set of fields. With
this extension, backend users select the page fields they want to edit directly
in the module.

For example, the subtitles, URL segments and descriptions for search engines of
a whole page tree can be translated in one form.

## At a glance

| Item | Value |
|------|-------|
| Extension key | `l10ntable_extended` |
| Composer package | [`erhaweb/l10ntable-extended`](https://packagist.org/packages/erhaweb/l10ntable-extended) |
| TYPO3 support | <code>^13.4.18 &#124;&#124; ^14.3</code> |
| PHP requirement | `>= 8.2` |
| License | [GPL-2.0-or-later](LICENSE.txt) |
| Documentation | [English](https://docs.typo3.org/p/erhaweb/l10ntable-extended/main/en-us/), [German](https://docs.typo3.org/p/erhaweb/l10ntable-extended/main/de-de/) |
| TER | [extensions.typo3.org](https://extensions.typo3.org/extension/l10ntable_extended) |
| Source | [GitHub](https://github.com/ErHaWeb/l10ntable_extended) |
| Issues | [GitHub Issues](https://github.com/ErHaWeb/l10ntable_extended/issues) |

This table describes version 2. Version 1.x supports TYPO3 12.4 and 13.4.

## Highlights

- Edit the page properties of many pages of a language in one form.
- Select the fields in the Localization Overview, without any configuration.
- Page fields added to the TCA by other extensions are available as well.
- The selection is stored per backend user and applies to the default language
  and all translations.
- Return to the default fields of TYPO3 at any time.
- Permissions, validation and saving remain up to FormEngine and DataHandler.

## Installation

```bash
composer require erhaweb/l10ntable-extended
```

Flush all caches afterwards. Installations without Composer use the package from
the TYPO3 Extension Repository.

When updating from version 1.x, follow the
[upgrade instructions](https://docs.typo3.org/p/erhaweb/l10ntable-extended/main/en-us/Upgrade/).

## Preview

![Localization Overview with the button "Select fields" in the doc header](Documentation/Images/LocalizationOverview.png)

![Dialog "Select fields to edit" with five selected page fields](Documentation/Images/FieldSelectorLocalizationOverview.png)

## Development

The [development guidelines](AGENTS.md) are binding for all contributions.
`Build/Scripts/runTests.sh -h` lists all tests, checks and build commands:

```bash
Build/Scripts/runTests.sh -s composerInstall -t 14
Build/Scripts/runTests.sh -s functional
```

The release process and notes on future modernization are documented in
[MAINTENANCE.md](MAINTENANCE.md).

## Documentation and support

- [Official documentation](https://docs.typo3.org/p/erhaweb/l10ntable-extended/main/en-us/)
- [TYPO3 Extension Repository](https://extensions.typo3.org/extension/l10ntable_extended)
- [GitHub issues](https://github.com/ErHaWeb/l10ntable_extended/issues)
- [Source code](https://github.com/ErHaWeb/l10ntable_extended)
