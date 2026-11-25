# Project Plugins

Optional, reusable application components selected at development or build time. Each technology directory is independent and owns its README, CHANGELOG, tests, packaging and CI workflow.

## Repository rules

- No runtime code downloads, dynamic plugin loading, mandatory framework or shared runtime service.
- The consuming application owns routes, authentication, sessions, CSRF, database, installation locking, configuration persistence, outbound network policy and deployment.
- Versions are per component (`php/VERSION`). There is no repository-wide version. No release, tag or publishing workflow without separate owner approval.
- Documentation is English; existing Croatian setup labels are preserved.
- GitHub Flow: feature branches from `main`, focused pull requests.

## `php/`

Migrated from php-plugins#1 at `92299ca92877d6865bd019c7bb74bb019080d361`. The code was extracted unchanged from PHP Seed 0.1.0.

- Preserve PHP 8.2 compatibility, framework-neutral interfaces, the `installer/` and `modules/` relative paths, and the `PhpSeed\{Installer,Smtp,Pwa,WebPush}` namespaces. MojDoktor and RasporedVoznji vendor these files from PHP Seed 0.1.0 and call `PhpSeed\Installer\Modules::environment()`.
- Web Push requires PWA (`modules/web-push/module.json`). Keep that dependency enforced by `tools/build-release.py` and its tests.
- Web Push sends only to trusted, server-configured service hosts. Never accept the allowlist from clients.
- Composer constraints live in each `module.json`. Consumers install and lock them and bundle `vendor/` in their own deployable archives.
- Proposed first independent version: 0.1.0, distributed as `php-plugins-v<version>[-<modules>].zip` plus its `.sha256` sidecar.
- Validate from `php/`: `php tests/smoke.php`, `python3 -m unittest discover -s tests -v`, `python3 tools/build-release.py`. CI also resolves the archive's Composer requirements and runs `tests/dependencies.php`.
