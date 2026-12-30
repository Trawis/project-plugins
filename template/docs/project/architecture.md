# Architecture and Technical Overview

- **Project**: <App name>
- **Status**: Current for <version>
- **Last Updated**: YYYY-MM-DD

## Purpose, Scope, and Quality Goals

<What the app does, its limits and the three to five most important quality goals.>

## System Context

<Users and external services.> Hosting is PHP and MariaDB without SSH, with one cron entry.

## Components and Responsibilities

Base, the same in every app:

| Component | Responsibility |
|---|---|
| `trawis/php-base` | Settings, headers, errors, sign-in, installer, cron, push, interface parts, translations |
| `config/base.php` | Which plugins this app uses |
| `app/Setup/AppInstall.php` | What this app adds to installation and upgrades |

Business, only in this app:

| Component | Responsibility | Dependencies |
|---|---|---|
| `app/Domain/<Area>/` | | |

## Important Runtime Flows

Every request: `public/index.php` checks the installation state → Laravel → route → controller → form request → domain service → database.

<Business flows, for example an import or a schedule change.>

## Data, Interfaces, and Integrations

<Main tables, API, public addresses and external sources.> Times are stored in UTC and shown in Europe/Zagreb.

## Configuration and Deployment

Private `.env`, private files in `storage/`, a ZIP with all libraries. See [Installation](installation.md).

## Cross-Cutting Concerns

Security, logging, rate limits, translations and accessibility come from the base. <Differences in this app.>

## Development and Validation

See [Development](development.md).

## Decisions and Design Records

- <Link to `designs/`>

## Risks, Technical Debt, and Open Questions

- <Risk>

## Detailed Documentation

- <Link to `business/`>
