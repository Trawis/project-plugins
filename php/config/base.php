<?php

declare(strict_types=1);

/*
 * Defaults of every plugin. An app writes its own config/base.php with the plugins it uses
 * and only the settings it changes.
 */
return [
    'plugins' => [],

    // Sign-in, sessions, recovery of passwords and invitations, on the app's own table of people.
    'accounts' => [
        // Eloquent model with the column "email"; it says itself which column holds the password.
        'model' => null,
        'guard' => null,
        // Only these rows are accounts, for example ['is_admin' => true].
        'where' => [],
        // Column that must be true to sign in.
        'active' => 'active',
        // A change of these columns ends the sessions, besides the password and the e-mail address.
        'ends_session' => [],
        // Attempts in so many minutes: per address, per address and account together, and wrong passwords per account.
        'limits' => ['minutes' => 15, 'address' => 100, 'pair' => 5, 'account' => 20],
        'captcha' => ['sign_in' => 'sign_in', 'recovery' => 'recovery'],
        'recovery_minutes' => 30,
        'invitations' => false,
        'invitation_hours' => 24,
        // Pages for recovery and activation, shown inside this Blade layout with the sections "title" and "content". No layout, no pages.
        // "class" is added to the page's <section>, so that it looks like the app's other forms.
        // "redirect" => false confirms a new password on the page itself, for a sign-in page that doesn't show the session's "message".
        'pages' => ['layout' => null, 'class' => '', 'sign_in' => '/', 'redirect' => true, 'middleware' => ['web']],
    ],

    // Log of changes made by people. Entries older than this are deleted when Audit::prune() runs; null keeps them all.
    'audit' => ['keep_days' => 730],

    // Cloudflare Turnstile. "attempts" limits the checks per address and form in 15 minutes.
    'captcha' => [
        'enabled' => false,
        'site_key' => '',
        'secret_key' => '',
        'attempts' => 20,
    ],

    // Download of the database, .env and the private files, on the status page. Needs "accounts" and "status".
    'backup' => [
        // Files and folders from the app's root.
        'files' => ['.env', 'VERSION', 'storage/app/private'],
    ],

    // Scheduled work: classes that extend Trawis\Base\Cron\Task, in the order in which they run.
    'cron' => ['tasks' => []],

    // Security headers, request checks, safe database logs and error pages.
    'http' => [
        // Route names of the pages that show a CAPTCHA, or ['*'] for an app with one page.
        'captcha_on' => [],
        // 'secure' sends HSTS over HTTPS only, 'always' also behind a server that hides HTTPS from PHP.
        'hsts' => 'secure',
        // Addresses whose errors are always JSON, for example ['api/*']. Other requests get JSON when they ask for it.
        'api' => [],
        // Servers in front of the app, such as a CDN: "cloudflare", or addresses and ranges with commas between them.
        'proxies' => '',
    ],

    // Languages, dates and holidays.
    'locale' => [
        // Folders in lang/. With one language, visitors get no choice.
        'available' => ['hr'],
        'default' => 'hr',
        // Times are stored in app.timezone and shown in this zone.
        'timezone' => 'Europe/Zagreb',
        // Text groups that the page's JavaScript may read, for example 'ui' for lang/<language>/ui.php.
        'browser' => [],
    ],

    // Privacy notice, and copy and removal of a person's data.
    'privacy' => [
        // Class that extends Trawis\Base\Privacy\Notice.
        'notice' => null,
        // What only the operator knows, for example ['controller' => …, 'contact' => …], usually from .env.
        'details' => [],
        // Shown inside this Blade layout with the sections "title" and "content". No layout, no page.
        'layout' => null,
        'class' => '',
        'path' => '/privacy',
        'middleware' => [],
        // Class that implements Trawis\Base\Privacy\PersonalData.
        'data' => null,
    ],

    // Installable app and push messages. The app shows the files only when "enabled" is true.
    'pwa' => [
        'enabled' => false,
        'theme_color' => '#ffffff',
        'background_color' => '#ffffff',
        // Full paths of the PNG files.
        'icons' => ['192' => null, '512' => null],
        'push' => [
            'enabled' => false,
            'icon' => '/pwa-icon-192.png',
            'vapid' => ['subject' => null, 'publicKey' => null, 'privateKey' => null],
            // Where the browser reports a renewed subscription: a POST with the new subscription and the saved "state".
            'renew_url' => null,
        ],
    ],

    // Status page for administrators: warnings, tasks, recent errors, test e-mail, change log and versions.
    'status' => [
        // Shown inside this Blade layout with the sections "title" and "content". No layout, no page.
        'layout' => null,
        'class' => '',
        'path' => '/admin/status',
        // Must let only administrators in.
        'middleware' => ['web'],
        // Public address that answers {"status":"ok"} while the app and its database work; null for none.
        'health' => '/health',
        // Class that implements Trawis\Base\Status\Warnings, for the app's own warnings.
        'warnings' => null,
    ],

    // Theme, dialogs, messages and requests of the page.
    'ui' => [
        // Name under which the browser remembers the chosen theme.
        'theme_key' => 'theme',
        // Colour of the browser's own bar, for pages with <meta name="theme-color">.
        'browser_bar' => ['light' => '#ffffff', 'dark' => '#000000'],
    ],
];
