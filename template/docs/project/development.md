# Development

## Setup

<Commands to run the app locally with made-up data.>

## Tests

| Test | Command | Runs in CI |
|---|---|---|
| Unit and feature | `composer --working-dir=src test` | Yes |
| Install and upgrade from the last release | <command> | Yes |
| Browser and accessibility | <command> | Yes |
| Static analysis and code style | <command> | Yes |

CI runs on `main`, on version tags and when started by hand. It doesn't run on pull requests. For a risky change, start it by hand on the branch before merging.

## Translations

Texts are in `src/lang/<language>/`. PHP and JavaScript read the same files. Croatian is complete; every other language must have the same keys.

## Base updates

Dependabot proposes new versions of `trawis/php-base`. Read its changelog and start CI by hand on that branch before merging.

## Releases

Change `src/VERSION`, `CHANGELOG.md` and `docs/releases/`. Merging to `main` builds, checks and publishes the ZIP.
