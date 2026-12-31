# Project Plugins

The shared base for self-hosted Laravel apps that run on ordinary PHP hosting. It is one Composer package, `trawis/php-base`, with plugins that each app switches on.

See the [ecosystem architecture and compatibility contract](https://github.com/Trawis/repo-seed/blob/main/docs/project/architecture.md) for the boundaries between Repo Seed, Project Plugins and Project Tools.

## Why

Apps on the same kind of hosting need the same things: an installer that works without SSH, sign-in, security headers, push messages, scheduled tasks. Written once, a fix reaches every app through a version update. The business part stays in each app.

## Plugins

| Plugin | Contents | State |
|---|---|---|
| `captcha` | Cloudflare Turnstile check | Ready |
| `http` | Security headers, request checks, safe error logs, error pages | Ready |
| `pwa` | Manifest, service worker, push messages | Ready |
| `locale` | Translations for PHP and JavaScript, dates, public holidays | Ready |
| `mail` | SMTP checks, clear failure reasons, test message | Ready |
| `accounts` | Sign-in, sessions, recovery, invitations | Ready |
| `audit` | Who changed what | Ready |
| `installer` | Install, upgrade and repair in the browser | Planned |
| `cron` | Scheduled tasks and their state | Planned |
| `status` | Status page, health check, recent errors | Planned |
| `ui` | Theme, forms, dialogs, messages | Planned |
| `privacy` | Privacy page, copy and removal of personal data | Planned |

The classes in `Trawis\Base\Settings` need no switch. They read `.env` exactly as written and check addresses and optional features, also before Laravel starts.

## Use in an app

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
- `Invitations` sends a link, gives a link to hand over, or sets the first password. A link that can't be sent leaves the earlier one valid.

### Push subscriptions that the browser renews

Set `pwa.push.renew_url`. The service worker sends the new subscription there. An app without accounts can save what proves that a subscription belongs to this browser, and gets it back as `state`:

```js
const cache = await caches.open('base-push');
await cache.put('/base-push-state', new Response(JSON.stringify({ token })));
```

### Texts and languages

Texts live in `lang/<language>/<group>.php`. List the groups that the page's JavaScript may read in `locale.browser`:

```js
import { loadTexts } from '/base/locale.js';

const text = await loadTexts();
text('ui.teams', { count: 5 });
```

Write counted texts as plain forms: `:count tim|:count tima|:count timova` in Croatian, two forms in English. PHP and JavaScript then choose the same one. In a test, `TextCheck::problems(lang_path())` returns missing texts, wrong plural forms and different placeholders.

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
