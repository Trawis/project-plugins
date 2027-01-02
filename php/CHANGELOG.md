# Changelog

## 1.2.0

Security:

- `accounts`: the page for a forgotten password answers before the message is sent, so the time it takes no longer shows whether an address has an account.
- `accounts` and installer: common passwords, and ones that follow from the e-mail address or the name of the app, are refused. Existing passwords keep working.
- `accounts`: a browser that has signed in before has its own limit, so that wrong passwords from elsewhere don't lock the owner out. This uses the new cookie `known-…`.
- `accounts`: the owner gets a message when the password changes. The change log records failed sign-ins and lock-outs.
- Installer: the first installation asks for a code from a file on the server, so that nobody else can finish it. Not on a developer's own computer.
- `http`: `http.proxies` names the servers that may tell the visitor's address, such as a CDN. The status page warns when it is missing.
- `http` and installer: PHP's version is no longer sent.

New:

- `backup`: the status page downloads one ZIP with the database, the settings and the private files.
- `status`: equal entries of the change log that follow each other are shown once, with their number.

For apps: switch on `backup`, pass `TRUSTED_PROXIES` to `http.proxies`, pass the e-mail address to `Passwords::hash()`, and name the new cookie in the privacy notice.

## 1.1.0

- `locale`: `Dates::day()` gives the local day of a stored time.
- `mail`: one set of SMTP rules, plain-text messages, a test message, and a clear reason when a message can't be sent.
- `accounts`: sign-in, sessions that end when the password or rights change, recovery of passwords, invitations and limits for attempts, on the app's own table of people. Links are kept in the new table `base_account_links`. Needs `captcha` and `mail`.
- `audit`: a log of who changed what, in the new table `base_audit`. It refuses passwords and tokens.
- `cron`: tasks that run as often as they should, never twice at once, with their state in the new table `base_tasks`, and hourly clean-up of expired data.
- `status`: a page for administrators with warnings, tasks, recent errors, a test message, the change log and versions, and the public address `/health`.
- Installer: one form for installation, upgrade and repair in every app.
- `http`: one format for every failed API request, with a code for the program and a text for people.
- `privacy`: a public notice that is a draft until the operator's details are filled in, a copy of a person's data, and its removal.
- `ui`: light and dark theme, dialogs with a way back, short messages, requests, and HTML that shows every value as text.

## 1.0.0

First version of the package.

- Set up `trawis/php-base`: plugins are switched on in `config/base.php`, and an unknown name is reported.
- Settings: read the installer's `.env` value for value, compare app addresses, and check the installer's optional features. These are plain classes that need no plugin switch, because config files and the installer use them.
- `captcha`: check Cloudflare Turnstile answers, with a limit per address and form.
- `http`: security headers on every response, `base.origin` and `base.json` checks for APIs, database errors logged without entered values, and error pages in the app's language.
- `pwa`: manifest, service worker and icons, push sending to the browser vendors' services only, and renewed subscriptions reported to the app. Needs `minishlink/web-push` for sending.
- `locale`: language choice, one set of texts for PHP and JavaScript, Croatian texts for Laravel's rules, dates, Croatian public holidays, and a check for missing texts.

The entries below describe the older copy-in modules.

## Older modules 0.1.0 - Unreleased

Proposed first independent package version. Not published; publication requires separate approval.

- Validate PHP 8.2 and 8.4 and install actual Composer dependencies from the archive manifest; exercise SMTP message construction and VAPID key generation without sending.

- Require PHPMailer 7.4 or later for the SMTP module; earlier releases are blocked by published security advisories.
- Extract SMTP, PWA, Web Push and optional-module installer helpers from PHP Seed 0.1.0 without changing their runtime interfaces.
- Add independent selective source packs and build validation.
