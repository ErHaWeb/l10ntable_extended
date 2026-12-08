#!/usr/bin/env bash

#
# Extension-local test runner for EXT:l10ntable_extended.
#
# Runs every suite either inside the official TYPO3 core testing PHP image
# (docker/podman, default) or directly on the host (-b host).
#

set -eu -o pipefail

loadHelp() {
    cat <<EOF
Usage: Build/Scripts/runTests.sh [options] [-- extra arguments]

Options:
    -s <suite>
        composerInstall   Install TYPO3 (see -t) and dev dependencies into .Build/
        composerValidate  Validate composer.json
        lintPhp           PHP syntax check
        buildJs           Check the types of Build/Sources/TypeScript against TYPO3 v13
                          and v14 and generate Resources/Public/JavaScript
        checkJs           Same as buildJs, but only compare the result with
                          Resources/Public/JavaScript
        lintYaml          YAML syntax check (Configuration, CI workflow, OpenSpec)
        lintXliff         XLIFF well-formedness check
        cgl               PHP coding guidelines (dry-run)
        cglFix            PHP coding guidelines (fix)
        phpstan           PHPStan
        functional        Functional tests (sqlite)
        artefact          Create and verify the TER package of the current working directory
                          in tailor-version-artefact/
        renderDocs        Render the English and German manual (docker or podman), fail on
                          warnings
        clean             Remove all generated files: .Build/, .cache/, var/,
                          Build/node_modules/, Documentation-GENERATED-temp/,
                          tailor-version-artefact/
    -t <13|14>            TYPO3 major version for composerInstall (default: 14)
    -p <8.2|8.3|8.4|8.5|8.6>
                          PHP version of the container image (default: 8.2)
    -b <docker|podman|host>
                          Execution backend (default: docker or podman if available)
    -h                    Show this help

Examples:
    Build/Scripts/runTests.sh -s composerInstall -t 13
    Build/Scripts/runTests.sh -s functional -p 8.3
    Build/Scripts/runTests.sh -b host -s phpstan
EOF
}

# An exported CDPATH could lead to another project
unset CDPATH
THIS_SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" >/dev/null && pwd)"
cd "${THIS_SCRIPT_DIR}/../../" || exit 1
ROOT_DIR="${PWD}"

TEST_SUITE=""
TYPO3_VERSION="14"
PHP_VERSION="8.2"
CONTAINER_BIN=""

while getopts "s:t:p:b:h" OPT; do
    case ${OPT} in
        s) TEST_SUITE=${OPTARG} ;;
        t) TYPO3_VERSION=${OPTARG} ;;
        p) PHP_VERSION=${OPTARG} ;;
        b) CONTAINER_BIN=${OPTARG} ;;
        h) loadHelp; exit 0 ;;
        *) loadHelp >&2; exit 1 ;;
    esac
done
shift $((OPTIND - 1))

if ! [[ ${TYPO3_VERSION} =~ ^(13|14)$ ]]; then
    echo "Unsupported TYPO3 major: ${TYPO3_VERSION}" >&2
    exit 1
fi
if ! [[ ${PHP_VERSION} =~ ^(8.2|8.3|8.4|8.5|8.6)$ ]]; then
    echo "Unsupported PHP version: ${PHP_VERSION}" >&2
    exit 1
fi

if [ -z "${CONTAINER_BIN}" ]; then
    if command -v docker >/dev/null 2>&1; then
        CONTAINER_BIN="docker"
    elif command -v podman >/dev/null 2>&1; then
        CONTAINER_BIN="podman"
    else
        CONTAINER_BIN="host"
    fi
fi
if ! [[ ${CONTAINER_BIN} =~ ^(docker|podman|host)$ ]]; then
    echo "Unsupported backend: ${CONTAINER_BIN}" >&2
    exit 1
fi

IMAGE_PHP="ghcr.io/typo3/core-testing-php${PHP_VERSION//./}:latest"
CONTAINER_OPTIONS=(
    --rm --init
    -e COMPOSER_CACHE_DIR="${ROOT_DIR}/.cache/composer"
    -e npm_config_cache="${ROOT_DIR}/.cache/npm"
    -v "${ROOT_DIR}:${ROOT_DIR}" -w "${ROOT_DIR}"
)
if [ "$(uname)" != "Darwin" ] && [ "${CONTAINER_BIN}" = "docker" ]; then
    CONTAINER_OPTIONS+=(--user "$(id -u):$(id -g)")
fi

# Runs a shell command with PHP and Composer available. All further arguments are appended to it.
runPhp() {
    local command="$1 \"\$@\""
    shift
    mkdir -p .cache .Build/Web/typo3temp/var/tests
    if [ "${CONTAINER_BIN}" = "host" ]; then
        bash -c "${command}" bash "$@"
    else
        "${CONTAINER_BIN}" run "${CONTAINER_OPTIONS[@]}" "${IMAGE_PHP}" /bin/sh -c "${command}" sh "$@"
    fi
}

# Runs a shell command with Node.js available, preferably on the host.
runNode() {
    mkdir -p .cache
    if [ "${CONTAINER_BIN}" = "host" ] || command -v npm >/dev/null 2>&1; then
        bash -c "$1"
    else
        "${CONTAINER_BIN}" run "${CONTAINER_OPTIONS[@]}" docker.io/library/node:22-alpine /bin/sh -c "$1"
    fi
}

# Tries twice, because macOS Finder may add .DS_Store files during the deletion.
removeGenerated() {
    rm -rf "$@" 2>/dev/null || rm -rf "$@"
}

# The build script of Build/package.json, followed by the output directory
BUILD_JS="cd Build && npm ci --ignore-scripts --no-audit --no-fund && npm run build -- --outdir=../"

case ${TEST_SUITE} in
    composerInstall)
        # Composer cannot switch the TYPO3 major version in place
        removeGenerated .Build/vendor .Build/bin
        # Narrows the constraint of composer.json for this run only
        runPhp "composer update --no-ansi --no-interaction --no-progress --with 'typo3/cms-core:^${TYPO3_VERSION}'" "$@"
        ;;
    composerValidate)
        runPhp "composer validate --no-check-lock --strict"
        ;;
    lintPhp)
        runPhp "find Build Classes Configuration Tests ext_emconf.php -name '*.php' -print0 | xargs -0 -n1 -P4 php -l >/dev/null"
        ;;
    buildJs)
        runNode "${BUILD_JS}Resources/Public/JavaScript"
        ;;
    checkJs)
        removeGenerated .cache/JavaScript
        runNode "${BUILD_JS}.cache/JavaScript"
        # Fails if buildJs has not been run after a change
        diff -r -x .DS_Store .cache/JavaScript Resources/Public/JavaScript
        ;;
    lintYaml)
        runPhp ".Build/bin/yaml-lint --parse-tags Configuration .github openspec"
        ;;
    lintXliff)
        runPhp "find Resources/Private/Language -name '*.xlf' -print0 | xargs -0 -n1 php -r '\$d = new DOMDocument(); if (!@\$d->load(\$argv[1])) { fwrite(STDERR, \"Invalid XML: \" . \$argv[1] . PHP_EOL); exit(1); }'"
        ;;
    cgl)
        runPhp "PHP_CS_FIXER_IGNORE_ENV=1 .Build/bin/php-cs-fixer fix --config=Build/php-cs-fixer/config.php --dry-run --diff -v" "$@"
        ;;
    cglFix)
        runPhp "PHP_CS_FIXER_IGNORE_ENV=1 .Build/bin/php-cs-fixer fix --config=Build/php-cs-fixer/config.php" "$@"
        ;;
    phpstan)
        runPhp ".Build/bin/phpstan analyse --no-progress --memory-limit=1G --configuration=Build/phpstan/phpstan.neon" "$@"
        ;;
    functional)
        runPhp "typo3DatabaseDriver=pdo_sqlite php -d memory_limit=1G .Build/bin/phpunit -c Build/phpunit/FunctionalTests.xml" "$@"
        ;;
    artefact)
        runPhp "bash Build/Scripts/testTerArtefact.sh"
        ;;
    renderDocs)
        if [ "${CONTAINER_BIN}" = "host" ]; then
            echo "renderDocs requires docker or podman" >&2
            exit 1
        fi
        # Includes Documentation/Localization.*
        "${CONTAINER_BIN}" run --rm -v "${ROOT_DIR}:/project" ghcr.io/typo3-documentation/render-guides:latest \
            --no-progress --fail-on-log --config=Documentation Documentation
        ;;
    clean)
        # composerInstall creates var/, renderDocs Documentation-GENERATED-temp/
        removeGenerated .Build .cache var Build/node_modules Documentation-GENERATED-temp tailor-version-artefact
        ;;
    *)
        loadHelp >&2
        exit 1
        ;;
esac
