# Project Plugins

The shared base for self-hosted Laravel apps that run on ordinary PHP hosting. It is one Composer package, `trawis/php-base`, with plugins that each app switches on.

See the [ecosystem architecture and compatibility contract](https://github.com/Trawis/repo-seed/blob/main/docs/project/architecture.md) for the boundaries between Repo Seed, Project Plugins and Project Tools.

## Why

Apps on the same kind of hosting need the same things: an installer that works without SSH, sign-in, security headers, push messages, scheduled tasks. Written once, a fix reaches every app through a version update. The business part stays in each app.

## Plugins

| Plugin | Contents | State |
|---|---|---|
| `settings` | Reads `.env` exactly as written, checks options | Planned |
| `captcha` | Cloudflare Turnstile check | Planned |
| `http` | Security headers, request checks, safe error logs, error pages | Planned |
| `pwa` | Manifest, service worker, push messages | Planned |
| `locale` | Translations for PHP and JavaScript, dates, public holidays | Planned |
| `mail` | SMTP checks, clear failure reasons, test message | Planned |
| `accounts` | Sign-in, sessions, recovery, invitations | Planned |
| `audit` | Who changed what | Planned |
| `installer` | Install, upgrade and repair in the browser | Planned |
| `cron` | Scheduled tasks and their state | Planned |
| `status` | Status page, health check, recent errors | Planned |
| `ui` | Theme, forms, dialogs, messages | Planned |
| `privacy` | Privacy page, copy and removal of personal data | Planned |

## Requirements

PHP 8.3 or newer and Laravel 13.

## Versions

The package has one version for all plugins, published as Git tags. Nothing is released yet. See the [changelog](php/CHANGELOG.md).

## Older modules

[`php/installer`](php/installer) and [`php/modules`](php/modules) are the earlier copy-in modules (SMTP, PWA, Web Push). They stay until the plugins replace them and get no new features. See [php/README.md](php/README.md).

## Security

See [SECURITY.md](SECURITY.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Coding agents start from [AGENTS.md](AGENTS.md) and [.agents/project.md](.agents/project.md). Agent guidance is managed by [Repo Seed](https://github.com/Trawis/repo-seed) (library profile); update it only through its sync command.

## License

MIT, see [php/LICENSE](php/LICENSE).
