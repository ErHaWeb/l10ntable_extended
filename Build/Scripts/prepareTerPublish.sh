#!/usr/bin/env bash

#
# Validates a release tag and generates the TER upload comment from the commits
# since the previous release, see MAINTENANCE.md.
#
# shellcheck disable=SC2016 # "$" in PHP code

set -euo pipefail

VERSION="${1:-}"
OUTPUT_FILE="${2:-}"
RELEASE_PATH="${3:-.}"

fail() {
    echo "$1" >&2
    exit 1
}

[[ -n "${VERSION}" ]] || fail "Usage: $0 <version> [output-file] [release-path]"
[[ "${VERSION}" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || fail "Version '${VERSION}' must match x.y.z."
[[ -d "${RELEASE_PATH}" ]] || fail "Release path '${RELEASE_PATH}' does not exist."

cd "${RELEASE_PATH}"

TAG_COMMIT="$(git rev-parse --verify --quiet "refs/tags/${VERSION}^{commit}")" || fail "Tag '${VERSION}' does not exist."
[[ "$(git rev-parse HEAD)" == "${TAG_COMMIT}" ]] || fail "Current checkout must match tag '${VERSION}'."

# Version markers
EXT_EMCONF_VERSION="$(php -r '$_EXTKEY = "l10ntable_extended"; require "ext_emconf.php"; echo $EM_CONF[$_EXTKEY]["version"] ?? "";')"
COMPOSER_VERSION="$(php -r 'echo json_decode(file_get_contents("composer.json"), true, 512, JSON_THROW_ON_ERROR)["extra"]["typo3/cms"]["version"] ?? "";')"
[[ "${EXT_EMCONF_VERSION}" == "${VERSION}" ]] || fail "ext_emconf.php version '${EXT_EMCONF_VERSION}' does not match tag '${VERSION}'."
[[ "${COMPOSER_VERSION}" == "${VERSION}" ]] || fail "composer.json version '${COMPOSER_VERSION}' does not match tag '${VERSION}'."

# Both manuals
for DOCUMENTATION in Documentation Documentation/Localization.de_DE; do
    GUIDES="${DOCUMENTATION}/guides.xml"
    [[ -f "${GUIDES}" ]] || fail "${GUIDES} is missing."
    GUIDES_VERSION="$(php -r '$project = simplexml_load_file($argv[1])->project; echo $project["release"], " ", $project["version"];' "${GUIDES}")"
    [[ "${GUIDES_VERSION}" == "${VERSION} ${VERSION%.*}" ]] || fail "${GUIDES} release and version '${GUIDES_VERSION}' do not match tag '${VERSION}'."

    CHANGELOG="${DOCUMENTATION}/Changelog/${VERSION//./-}.rst"
    grep -Eqs "^${VERSION//./\\.} - .+ [0-9]{4}$" "${CHANGELOG}" || fail "${CHANGELOG} is missing or has no release date."
done

# License
LICENSE_NAME="$(php -r 'echo implode(",", (array)(json_decode(file_get_contents("composer.json"), true, 512, JSON_THROW_ON_ERROR)["license"] ?? ""));')"
[[ "${LICENSE_NAME}" == "GPL-2.0-or-later" ]] || fail "composer.json license must be GPL-2.0-or-later."
[[ -f LICENSE.txt ]] || fail "LICENSE.txt file is missing."

# Upload comment, without the release commit itself
PREVIOUS_TAG="$(git describe --tags --abbrev=0 --match '[0-9]*.[0-9]*.[0-9]*' "${TAG_COMMIT}^")" || fail "No release before '${VERSION}' found."
COMMENT="$(git log --no-merges --pretty=format:%s "${PREVIOUS_TAG}..${TAG_COMMIT}^")"
[[ -n "${COMMENT}" ]] || fail "Release comment would be empty for tag '${VERSION}'."

if [[ -n "${OUTPUT_FILE}" ]]; then
    printf 'comment<<__TER_COMMENT__\n%s\n__TER_COMMENT__\n' "${COMMENT}" >> "${OUTPUT_FILE}"
fi

printf 'Prepared TER release metadata for %s\nPrevious tag: %s\n\n%s\n' "${VERSION}" "${PREVIOUS_TAG}" "${COMMENT}"
