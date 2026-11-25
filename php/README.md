# PHP Plugins

Optional, framework-neutral PHP components for independent self-hosted applications, extracted unchanged from the earlier PHP Seed 0.1.0 package. The PHP core helpers and starters are in [Project Seeds](https://github.com/Trawis/project-seeds/tree/main/php).

| Directory | Component |
|---|---|
| installer/ | Optional module selection and Croatian form fragment |
| modules/smtp/ | TLS SMTP configuration and transport |
| modules/pwa/ | Manifest and service worker |
| modules/web-push/ | VAPID, subscription helper and transport (requires PWA) |

PHP 8.2 minimum (8.4 recommended). Python 3.10+ is required only to build source packs.

```sh
python3 tools/build-release.py
python3 tools/build-release.py --modules smtp,pwa
php tests/smoke.php
python3 -m unittest discover -s tests -v
```

Select components at development/build time. Install and lock only required Composer dependencies in the consuming application and include its vendor/ in the deployable release. The source ZIP is not a deployable application. Never download executable code during web setup.

## Versioning and distribution

This component is versioned independently in [VERSION](VERSION); 0.1.0 is the proposed first independent package version. The intended distribution is the versioned source archive `php-plugins-v<version>.zip` (or `php-plugins-v<version>-<modules>.zip` for a subset) with its SHA-256 sidecar, verified with `sha256sum -c`. The archive keeps the `installer/` and `modules/` layout of the published PHP Seed 0.1.0 release. No release is published and CI does not publish automatically.

See [integration](docs/INTEGRATION.md), [security](SECURITY.md) and [changelog](CHANGELOG.md). This repository does not own application authentication, database, routes, or installation lifecycle.

CI checks PHP 8.2 and 8.4, builds and verifies the source archive, then resolves its Composer manifest in an isolated consumer directory. The dependency checks construct an SMTP message and generate VAPID keys without sending or printing private keys. Applications own their production lockfiles and actual delivery verification.
