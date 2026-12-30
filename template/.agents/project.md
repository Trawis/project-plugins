# Project-specific instructions

## Purpose

<What the app is and for whom.>

## Base

- Shared behavior belongs to `trawis/php-base`. Fix it there, not in this app.
- Follow the common template in Trawis/project-plugins. Its structure check must pass.
- No text for users outside `src/lang/`.

## Business rules that must not change without approval

- <Rule>

## Changes and releases

- One topic per pull request. A change to the app raises `src/VERSION` and adds `CHANGELOG.md` and `docs/releases/vX.Y.Z.md`; documents, CI and tests alone don't.
- Merging a new version into `main` publishes it. Never change a published release.
- <Checks that this app needs before a merge.>

## Data and privacy

- Tests, issues and documents use made-up people and `example.test` addresses.

## Out of scope

- <What must not be added.>
