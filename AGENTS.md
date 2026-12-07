# Development guidelines

Binding for every implementation, refactoring, bugfix, review and architecture decision in this repository, for humans
and agents alike. This file is the single source for development rules; other files only refer to it.

## Project

- TYPO3 extension `l10ntable_extended`, Composer package `erhaweb/l10ntable-extended`.
- `composer.json` defines the supported TYPO3 and PHP versions. Never change them without explicit request.
- Write code, comments, documentation, OpenSpec artifacts and commit messages in English. The English manual is the
  primary version; apply changes of its content to the German manual in `Documentation/Localization.de_DE/` as well.
- No XCLASS, no Core patches, no monkey patching, no copies of Core controllers or templates.
- OpenSpec (`openspec/`) defines *what* the extension does, this file *how* it is built. Do not change the specified
  scope on your own. If both conflict, name the conflict and let the maintainer decide.
- Follow the release process documented in `MAINTENANCE.md`. Record modernization opportunities deferred due to TYPO3
  version compatibility there, not in `TODO` comments, if they have a concrete benefit. Revisit them when the minimum
  supported TYPO3 version changes.

## Quality goal

Working code and formal version compatibility are not enough. The goal is a lean, robust, future-proof implementation
that makes the best use of the native features of the supported TYPO3 versions. Long-term maintainability and the
avoidance of unnecessary complexity have top priority.

Guiding question: how would this be implemented today if it were part of the TYPO3 Core, given that this extension is
maintained independently?

## Principles

### Native first
- Before writing own code, check whether TYPO3 or PHP already provides a solution. Never reimplement Core functionality.
- Prefer stable, publicly documented APIs and the patterns of current Core code, coding guidelines and changelogs.
- Never use deprecated APIs. Use internal or experimental ones only if no public API fits and own code would cost more
  to maintain. Then keep the usage local, test it on all supported versions and document it in
  `Documentation/Developer/Index.rst`.

### Modern by design
- Use current TYPO3 APIs and PHP language features where they improve clarity, maintainability, stability, security or
  future viability. Find out what the supported versions offer instead of relying on known patterns.
- "It still works" is no reason to keep a historical pattern. Check the code you touch for better alternatives.
- Modernization is no end in itself; every new pattern needs a concrete technical benefit.

### Simplicity first
- Choose the simplest solution that is functionally and technically complete. Prefer removing and consolidating code
  over adding code.
- Every class, method, abstraction, configuration layer and dependency must justify its existence. No wrappers,
  adapters, services, interfaces, DTOs or design patterns without concrete benefit, nothing for hypothetical needs.
- Fix causes, not symptoms. Remove obsolete code, redundancies and workarounds completely.

### Maintainability first
- Optimize for total long-term maintenance cost, not for short-term effort.
- Prefer clear, explicit, consistent code over clever constructs. It must be understandable without special project
  knowledge.
- One solution per problem: no parallel or competing implementations.
- Keep dependencies, coupling, side effects and implicit assumptions low.
- The same applies to tests, configuration, build tooling and documentation.

### Cross-version compatibility
- Use one shared, modern implementation for all supported versions, based on the best stable API they have in common.
- Add version-specific code only if it is technically required or its benefit clearly outweighs the maintenance cost.
  Keep it local and minimal; no compatibility layers, no preparation for future versions.
- Remove compatibility code as soon as its version is no longer supported.

### Core consistency
- Follow current Core conventions for architecture, naming, file structure, formatting, configuration, UI and
  interaction.
- Use the native APIs for dependency injection, events, routing, localization, TCA, records, permissions and backend
  integration.
- Use native backend components, ViewHelpers, JavaScript modules and CSS classes. No own UI components, styles or
  JavaScript dependencies where these suffice.
- Avoid unnecessary build steps and dependencies. Introduce development tooling when it provides a demonstrable benefit
  in terms of maintainability, type safety, code quality or alignment with TYPO3 Core conventions. Build processes must
  remain minimal, reproducible and independent of extension installation and runtime requirements.

### Critical evaluation
- Question existing code, past decisions and proposed solutions, including those in the task. Look for a simpler, more
  native or cheaper way to meet the requirement, and say so if its benefit does not justify the complexity.
- Separate necessary changes from optional improvements. Report optional ones instead of silently adding them.

### Verification over assumption
- Verify availability, signature, behavior and stability of an API in the Core source, documentation and changelogs of
  all supported versions. Do not rely on memory.
- Cover relevant behavior, edge cases and regressions with lean automated tests.
- Run the suites of `Build/Scripts/runTests.sh` (`-h` lists them) that the change affects, on all supported TYPO3 major
  versions. Exit codes decide, not filtered output.
- Passing tests do not prove good architecture. State explicitly what was not verified.

## Self-review before completing a task

1. Is this the simplest complete solution, and can any own code still be avoided?
2. Is there a more suitable native TYPO3 or PHP API, and are the supported versions used to their best?
3. Is every remaining abstraction and dependency justified?
4. Are deprecated APIs avoided, and internal ones as far as possible?
5. Are version differences reduced to the minimum?
6. Are obsolete code and redundancies completely removed?
7. Does the solution follow current Core conventions?
8. Will it stay understandable, cheap to maintain and easy to extend?
9. Is the relevant behavior verified on all supported versions?

Code that works but causes avoidable technical debt, complexity or maintenance effort does not meet the quality goal.
