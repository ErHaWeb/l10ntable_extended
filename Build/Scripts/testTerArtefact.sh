#!/usr/bin/env bash

#
# Creates and verifies the TER artefact of the working directory, without access to TER.
# Use Build/Scripts/runTests.sh -s artefact.
#
# shellcheck disable=SC2016 # "$" in PHP code

set -euo pipefail

export COMPOSER_HOME="${PWD}/.cache/tailor"
export TYPO3_EXCLUDE_FROM_PACKAGING="${PWD}/Build/Tailor/ExcludeFromPackaging.php"

# Tailor only compares the given version with composer.json
VERSION="$(php -r '$_EXTKEY = "l10ntable_extended"; require "ext_emconf.php"; echo $EM_CONF[$_EXTKEY]["version"];')"

composer global require --no-ansi --no-interaction --no-progress --prefer-dist typo3/tailor:2.1.0
php "${COMPOSER_HOME}/vendor/bin/tailor" -n create-artefact "${VERSION}" --path=.
bash Build/Scripts/verifyTerArtefact.sh "tailor-version-artefact/l10ntable_extended_${VERSION}.zip"
