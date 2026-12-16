# Project Plugins

Optional, reusable application components that a consuming application selects and copies at development or build time. There are no runtime downloads, no dynamic plugin loading and no shared runtime service.

See the [ecosystem architecture and compatibility contract](https://github.com/Trawis/repo-seed/blob/main/docs/project/architecture.md)
for the boundaries between Repo Seed, Project Seeds, Project Plugins, and Project Tools.

## When to use it

Use these components when a self-hosted application needs a small, framework-neutral implementation of a common optional feature and you want to own the integration yourself. If your framework already provides an equivalent (for example a native mail adapter), you may use that instead.

## Components

| Technology | Contents | Requirements | Docs |
|---|---|---|---|
| [PHP](php/) | SMTP, PWA, Web Push (requires PWA) and optional module-selection installer helpers | PHP 8.2+ (8.4 recommended); Composer in the consuming application; Python 3.10+ only to build source packs | [README](php/README.md) · [integration](php/docs/INTEGRATION.md) · [changelog](php/CHANGELOG.md) · [security](php/SECURITY.md) |

The PHP core helpers and application starters are in [Project Seeds](https://github.com/Trawis/project-seeds).

## Usage

1. Build a source pack with only the modules you need, for example `python3 tools/build-release.py --modules smtp,pwa` from `php/`.
2. Verify the archive with `sha256sum -c` against its `.sha256` sidecar.
3. Copy the selected `installer/` and `modules/` files into your application's private source tree, keeping their relative paths.
4. Install and lock the Composer requirements listed in the pack's `modules.json`, and bundle `vendor/` in your own deployable release.
5. Follow [php/docs/INTEGRATION.md](php/docs/INTEGRATION.md) for configuration, routes and assets.

## Validation

[.github/workflows/php.yml](.github/workflows/php.yml) lints the PHP and JavaScript, runs smoke and packaging tests on PHP 8.2 and 8.4, builds and verifies the source archive, and resolves its Composer requirements in an isolated directory. It does not send email or push notifications and does not publish anything.

## Versions and distribution

Versions are per component, with no repository-wide version. PHP plugins: 0.1.0 (unreleased), see [php/VERSION](php/VERSION). The intended distribution is a versioned source ZIP with a SHA-256 sidecar. No releases have been published from this repository.

## Security

See [SECURITY.md](SECURITY.md) and [php/SECURITY.md](php/SECURITY.md). The consuming application owns authorization, sessions, CSRF, storage, configuration and outbound network policy. Web Push must only send to trusted, server-configured push service hosts.

## Limitations

The components do not register routes, store subscriptions, schedule notifications or verify real delivery. Those remain application responsibilities. The optional installer form fragment uses Croatian labels.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Coding agents start from [AGENTS.md](AGENTS.md) and [.agents/project.md](.agents/project.md). Agent guidance is managed by [Repo Seed](https://github.com/Trawis/repo-seed) (library profile); update it only through its sync command.

## License

`php/LICENSE` is MIT.
