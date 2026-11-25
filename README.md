# Project Plugins

Optional reusable application components, selected at development or build time. No runtime downloads and no dynamic plugin loading. Each technology directory is independently usable and versioned.

| Technology | Contents | Docs |
|---|---|---|
| [PHP](php/) | SMTP, PWA, Web Push (requires PWA) and the optional module-selection installer helpers | [README](php/README.md) · [integration](php/docs/INTEGRATION.md) · [changelog](php/CHANGELOG.md) · [security](php/SECURITY.md) |

Run the PHP build and test commands from `php/`. The `installer/` and `modules/` paths and `PhpSeed` namespaces are unchanged from PHP Seed 0.1.0, so existing consumers can keep their vendored copies. The PHP core helpers and starters are in [Project Seeds](https://github.com/Trawis/project-seeds).

## Versions and distribution

Versions are per component; there is no repository-wide version. PHP plugins: 0.1.0, the proposed first independent version (unpublished), see [php/VERSION](php/VERSION). The intended distribution is a versioned source ZIP with a SHA-256 sidecar. No release is published, and the CI workflow ([php.yml](.github/workflows/php.yml)) only validates and uploads a build artifact.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md). Coding agents start from [AGENTS.md](AGENTS.md) and [.agents/project.md](.agents/project.md).

Repository guidance is managed by [Repo Seed](https://github.com/Trawis/repo-seed) 6.17.0 (library profile). Update it only through its sync command; never hand-edit `.repo-seed-state.json` or managed files.

## Provenance

`php/` was imported unchanged (Git blobs and file modes verified) from [php-plugins#1](https://github.com/Trawis/php-plugins/pull/1) at `92299ca92877d6865bd019c7bb74bb019080d361`. That code was itself extracted unchanged from [PHP Seed 0.1.0](https://github.com/Trawis/php-seed/tree/v0.1.0). Changes after import: version and distribution documentation, packaging-test assertions, and CI paths adapted to this layout. The source repository, pull request and releases are unchanged.

## License

`php/LICENSE` (MIT) is preserved as imported.
