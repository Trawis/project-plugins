# Project Plugins

The shared base for self-hosted Laravel apps: one Composer package, `trawis/php-base`, made of plugins that each app switches on.

## What belongs here

- Code goes into a plugin only when at least two apps use it. Business code, app names, app tables and app texts never do.
- Use Laravel's own feature when one exists. Add an option only when two apps need it.
- A plugin gets everything it needs from `config/base.php` or a small interface that the app implements.
- A plugin that an app does not list adds no routes, headers, tasks or tables.
- Tables created by a plugin start with `base_`.
- This repository is public. Files, commits, issues and pull requests never name the apps that use it or describe them. Examples and tests use made-up data.
- The base never depends on an app, and apps never change the base's files.

## Rules

- PHP 8.3 and Laravel 13. Plugins that use the database work on MariaDB, MySQL and SQLite.
- The installer plugin also has to work while `vendor/` is incomplete or old code is cached. It loads without Composer and clears OPcache first.
- Nothing is downloaded or installed at run time.
- Every text for users is in `php/lang/hr` and `php/lang/en`, with the same keys.
- Web Push sends only to the browser vendors' services. Never accept the list from a client.
- Never log passwords, tokens or values that people entered.
- One version for the whole package, published as a Git tag `vX.Y.Z`. A breaking change needs a new major version and an upgrade note in the changelog. The owner approves every tag.
- Files that apps don't need at run time stay out of the package through `.gitattributes`.
- Documentation is in English.
- GitHub Flow: feature branches from `main`, focused pull requests.

## Validation

From the repository root:

```sh
composer install
composer check
```

`composer check` runs the code style check, static analysis and all tests. CI runs it on PHP 8.3 and 8.4 on `main`, on tags and when started by hand.

## Older modules

`php/installer/` and `php/modules/` come from PHP Seed 0.1.0. They get no new features and are removed once the plugins replace them.
