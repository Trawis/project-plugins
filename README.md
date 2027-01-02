# Project Plugins

The shared base for self-hosted Laravel apps that run on ordinary PHP hosting. It is one Composer package, `trawis/php-base`, with plugins that each app switches on.

See the [ecosystem architecture and compatibility contract](https://github.com/Trawis/repo-seed/blob/main/docs/project/architecture.md) for the boundaries between Repo Seed, Project Plugins and Project Tools.

## Why

Apps on the same kind of hosting need the same things: an installer that works without SSH, sign-in, security headers, push messages, scheduled tasks. Written once, a fix reaches every app through a version update. The business part stays in each app.

## Plugins

| Plugin | Contents | State |
|---|---|---|
| `captcha` | Cloudflare Turnstile check | Ready |
| `http` | Security headers, request checks, safe error logs, error pages, one error format | Ready |
| `pwa` | Manifest, service worker, push messages | Ready |
| `locale` | Translations for PHP and JavaScript, dates, public holidays | Ready |
| `mail` | SMTP checks, clear failure reasons, test message | Ready |
| `accounts` | Sign-in, sessions, recovery, invitations | Ready |
| `audit` | Who changed what | Ready |
| `cron` | Scheduled tasks and their state, clean-up of expired data | Ready |
| `backup` | One ZIP with the database, settings and private files | Ready |
| `status` | Status page, health check, recent errors, test e-mail | Ready |
| `ui` | Theme, dialogs, messages, requests, text that is safe by default | Ready |
| `privacy` | Privacy page, copy and removal of personal data | Ready |

Two parts need no switch, because they also work before Laravel starts: `Trawis\Base\Settings` reads `.env` exactly as written and checks addresses and optional features, and `Trawis\Base\Setup` is the installer.

## Use in an app

The package is not on Packagist, so Composer needs its address once. Run this in the folder with the app's `composer.json`:

```sh
composer config repositories.php-base vcs https://github.com/Trawis/project-plugins
composer require trawis/php-base:^1.1
```

`composer update trawis/php-base` then brings every new 1.x version. Switch on the plugins you need:

```php
// config/base.php
use Trawis\Base\Settings\EnvFile;

$setting = EnvFile::reader(dirname(__DIR__).'/.env', static fn (string $key, mixed $default = null) => env($key, $default));

return [
    'plugins' => ['captcha'],
    'captcha' => [
        'enabled' => $setting('CAPTCHA_ENABLED', false),
        'site_key' => $setting('CAPTCHA_SITE_KEY', ''),
        'secret_key' => $setting('CAPTCHA_SECRET_KEY', ''),
    ],
];
```

### Accounts

The app keeps its own table and Eloquent model. Set the model, the column that must be true, and a Blade layout for the pages:

```php
'accounts' => [
    'model' => App\Models\Member::class,
    'active' => 'is_active',
    'ends_session' => ['role'],
    'invitations' => true,
    'pages' => ['layout' => 'layout', 'sign_in' => '/login'],
],
```

- `SignIn::attempt()` checks limits, CAPTCHA and password, and returns what happened.
- The middleware `base.signed-in` protects routes. A session ends when the password, the e-mail address or a column in `ends_session` changes.
- The pages `/forgot-password`, `/reset-password` and `/activate` come with the plugin.
- A new password must not be a common one, the e-mail address, or the name of the app. Apps that hash a password themselves call `Passwords::hash($password, $confirmation, $email)`.
- A browser that has signed in before has its own limit of attempts, so that nobody can lock the owner out. It needs the cookie `known-…`; name it in your privacy notice.
- The owner gets a message when the password changes, and the change log records failed sign-ins of existing accounts.
- `Invitations` sends a link, gives a link to hand over, or sets the first password. A link that can't be sent leaves the earlier one valid.

### Installer

`/install` installs, finishes and upgrades the app in the browser. The app says what it needs in `setup/Install.php`, a class that extends `AppInstall`: its name, the table of administrators, how to create the first one, and the tables, pages and files that must exist afterwards.

```php
// setup/app.php
$base = is_dir(__DIR__.'/base') ? __DIR__.'/base' : dirname(__DIR__).'/vendor/trawis/php-base/php/src';
require_once $base.'/Setup/load.php';
require_once __DIR__.'/Install.php';

return new Install(new Trawis\Base\Setup\Installation(dirname(__DIR__)));
```

```php
// public/index.php
$app = require dirname(__DIR__).'/setup/app.php';
(new Trawis\Base\Setup\FrontController($app))->run(static function (): void {
    require __DIR__.'/../vendor/autoload.php';
    (require __DIR__.'/../bootstrap/app.php')->handleRequest(Illuminate\Http\Request::capture());
});
```

```php
// setup/Installer.php: right after an upload, OPcache can still run the index.php of an earlier version, which opens this file.
$app = require __DIR__.'/app.php';
(new Trawis\Base\Setup\SetupPage($app, $_SERVER))->respond();
```

The build copies `php/src/Setup` and `php/src/Settings/AppUrl.php` to `setup/base/`, so that the installer also starts while `vendor/` is incomplete.

The files say what has to be done:

| State | When | What `/install` does |
|---|---|---|
| `install` | No `.env` | Asks for the code in `storage/app/private/setup-code.txt`, checks everything, writes `.env`, creates the tables and the first administrator |
| `adopt` | `.env` without `installation.json` | Finishes a first installation, or takes over one from before this file existed |
| `update` | Another version or build was uploaded | Upgrades after sign-in and a confirmed backup |
| `repair` | An upgrade stopped halfway | The same again |
| `downgrade`, `recovery` | An older version was uploaded, or `.env` is gone | Changes nothing and says what to restore |
| `ready` | Everything matches | Answers 404 |

`MovedFiles` moves private files during an upgrade: everything is copied and compared before the first original is removed.

### Scheduled tasks

Each task is a class that extends `Trawis\Base\Cron\Task` with a name, a label and `run()`. List them in `cron.tasks`. One cron entry starts them all, every minute:

```php
// cron.php
$app = require __DIR__.'/setup/app.php';
exit((new Trawis\Base\Setup\CronEntry($app))->run());
```

A task that throws is marked as failed and the others still run. `TaskFailed` is for failures that the task explains itself.

### Status page

Set `status.layout` and a middleware that lets only administrators in. A class that implements `Warnings` adds the app's own warnings, and `lang/<language>/audit.php` names its actions in the change log.

### Backup

The plugin `backup` adds a section to the status page. After the administrator enters the password again, it downloads one ZIP: the whole database as SQL (or the SQLite file), the files named in `backup.files`, and instructions for restoring. It needs the PHP extension `zip`, but no `mysqldump`. Nothing stays on the server.

The export covers tables of MySQL and MariaDB. It stops with an error when the database has views or triggers, instead of leaving them out.

### Apps behind a proxy or CDN

Visitors then arrive with the proxy's address, and everybody shares one limit of attempts. Name the proxies that may say who the visitor is:

```php
'http' => ['proxies' => $setting('TRUSTED_PROXIES', '')],
```

`TRUSTED_PROXIES=cloudflare` stands for Cloudflare's published ranges; other addresses and ranges are separated by commas. The status page warns when this is missing.

### Push subscriptions that the browser renews

Set `pwa.push.renew_url`. The service worker sends the new subscription there. An app without accounts can save what proves that a subscription belongs to this browser, and gets it back as `state`:

```js
const cache = await caches.open('base-push');
await cache.put('/base-push-state', new Response(JSON.stringify({ token })));
```

### Texts and languages

Texts live in `lang/<language>/<group>.php`. List the groups that the page's JavaScript may read in `locale.browser`, and put their address into the page with `<html data-texts="{{ \Trawis\Base\Locale\BrowserTexts::url() }}">`:

```js
import { loadTexts } from './base/locale.js';   // or '/base/locale.js' outside public/js

const text = await loadTexts();
text('ui.teams', { count: 5 });
```

Write counted texts as plain forms: `:count tim|:count tima|:count timova` in Croatian, two forms in English. PHP and JavaScript then choose the same one. In a test, `TextCheck::problems(lang_path())` returns missing texts, wrong plural forms and different placeholders. `TextCheck::usage()` returns keys in the code that don't exist and texts that nothing uses.

### Page

Put the theme into `<head>`, before the styles:

```blade
<script src="{{ \Trawis\Base\Ui\Assets::url('theme.js') }}"></script>
<link rel="stylesheet" href="{{ \Trawis\Base\Ui\Assets::url('ui.css') }}">
```

`<html data-theme="light|dark">` then always says what is shown. A button with `data-theme-toggle` changes it, and so does a `<select data-theme-select>` with the values `auto`, `light` and `dark`.

The app's own modules live in `public/js`. Their address holds a version that changes with any of them, so browsers keep them, and imports between them are relative:

```blade
@foreach (\Trawis\Base\Ui\Modules::all() as $module)
    <link rel="modulepreload" href="{{ $module }}">
@endforeach
<script type="module" src="{{ \Trawis\Base\Ui\Modules::url('app.js') }}"></script>
```

This works without further settings. With these lines in `public/.htaccess`, before the rule for `index.php`, Apache sends the app's modules without starting PHP:

```apache
RewriteRule ^js/[0-9a-f]{16}/([a-z0-9-]+\.js)$ js/$1 [E=VERSIONED:1,L]
Header always set Cache-Control "public, max-age=31536000, immutable" env=REDIRECT_VERSIONED
```

```js
import { dialogs, html, requests, toast } from './base/ui.js';

const api = requests({ text });
const pages = dialogs(document.querySelector('dialog'), document.querySelector('#dialog-body'));
pages.open(html`<h2>${note.title}</h2>`);       // the title is shown as text, whatever it holds
await api('/api/notes', { body: { day } }).then(() => toast(text('ui.saved')), (error) => toast(error.message));
```

Add `base::ui` to `locale.browser`, because these parts need its texts.

### Errors of the API

Every failed request gets the same answer:

```json
{ "code": "invalid", "message": "Text for people", "errors": { "day": ["Text for people"] } }
```

Programs decide by `code`; `errors` is there only when single fields are wrong. The plugin answers this way for the addresses in `http.api` and for every request that asks for JSON. The app's own failures use `RequestRefused::because(409, 'note_locked')` with a text in `lang/<language>/errors.php`, or `ApiErrors::response()`.

### Privacy

`privacy.notice` is a class that extends `Trawis\Base\Privacy\Notice`. It lists the details that only the operator knows and the sections of the page. The page is a draft until every detail is filled in; `missing()` names the settings, so an app can keep a feature off until then.

`privacy.data` is a class that implements `Trawis\Base\Privacy\PersonalData`, with everything the app stores about one account. `PersonalDataRequests::copy()` gives it to the person as a file. `PersonalDataRequests::remove()` clears it, together with the account's links and the details about it in the change log. The app decides who may call them, and writes the removal so that records others need stay without the name.

Backups still hold the data. Say in the notice how long they are kept.

The defaults of every plugin are in [php/config/base.php](php/config/base.php).

## Common template

[`template/`](template) holds the documents and the folder structure that every app follows, with a check that lists differences. See [template/tools/README.md](template/tools/README.md).

## Requirements

PHP 8.3 or newer and Laravel 13.

## Versions

The package has one version for all plugins, published as Git tags. See the [changelog](php/CHANGELOG.md).

## Older modules

[`php/installer`](php/installer) and [`php/modules`](php/modules) are the earlier copy-in modules (SMTP, PWA, Web Push). They stay until the plugins replace them and get no new features. See [php/README.md](php/README.md).

## Security

See [SECURITY.md](SECURITY.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Coding agents start from [AGENTS.md](AGENTS.md) and [.agents/project.md](.agents/project.md). Agent guidance is managed by [Repo Seed](https://github.com/Trawis/repo-seed) (library profile); update it only through its sync command.

## License

MIT, see [php/LICENSE](php/LICENSE).
