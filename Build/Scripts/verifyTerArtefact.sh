#!/usr/bin/env bash

#
# Checks the content of a TER artefact, see MAINTENANCE.md.
#
# shellcheck disable=SC2016 # "$" in PHP code

set -euo pipefail

ARTEFACT_PATH="${1:-}"

if [[ ! -f "${ARTEFACT_PATH}" ]]; then
    echo "Usage: $0 <artefact-path>" >&2
    exit 1
fi

requiredEntries=(
    "Classes/Controller/FieldSelectorController.php"
    "Classes/EventListener/LocalizationOverviewIntegration.php"
    "Classes/Routing/LocalizationOverviewUriBuilder.php"
    "Classes/Service/PageFieldSelection.php"
    "Configuration/Backend/AjaxRoutes.php"
    "Configuration/JavaScriptModules.php"
    "Configuration/Services.yaml"
    "Documentation/Changelog/Index.rst"
    "Documentation/Index.rst"
    "Documentation/Localization.de_DE/Changelog/Index.rst"
    "Documentation/Localization.de_DE/Index.rst"
    "LICENSE.txt"
    "README.md"
    "Resources/Private/Language/locallang_be.xlf"
    "Resources/Public/Icons/Extension.svg"
    "Resources/Public/JavaScript/field-selector.js"
    "composer.json"
    "ext_emconf.php"
)

# Hidden files, development files and translations, which are provided by the language packs
forbiddenEntries='(^|/)\.|^(AGENTS\.md|CLAUDE\.md|MAINTENANCE\.md|composer\.lock|crowdin\.yml)$|^(Build|Documentation-GENERATED-temp|Tests|openspec|tailor-version-artefact|var)/|\.locallang[^/]*\.xlf$'

archiveEntries="$(php -r '$zip = new ZipArchive(); if ($zip->open($argv[1]) !== true) { exit(1); } for ($i = 0; $i < $zip->numFiles; ++$i) { echo $zip->getNameIndex($i), PHP_EOL; }' "${ARTEFACT_PATH}")"

missingEntries="$(printf '%s\n' "${requiredEntries[@]}" | grep -Fvx "${archiveEntries}" || true)"
if [[ -n "${missingEntries}" ]]; then
    printf 'TER artefact is missing required files:\n%s\n' "${missingEntries}" >&2
    exit 1
fi

unexpectedEntries="$(grep -E "${forbiddenEntries}" <<< "${archiveEntries}" || true)"
if [[ -n "${unexpectedEntries}" ]]; then
    printf 'TER artefact contains excluded files:\n%s\n' "${unexpectedEntries}" >&2
    exit 1
fi

printf 'Verified TER artefact contents: %s\n' "${ARTEFACT_PATH}"
