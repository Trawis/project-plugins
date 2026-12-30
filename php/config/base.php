<?php

declare(strict_types=1);

/*
 * Defaults of every plugin. An app writes its own config/base.php with the plugins it uses
 * and only the settings it changes.
 */
return [
    'plugins' => [],

    // Cloudflare Turnstile. "attempts" limits the checks per address and form in 15 minutes.
    'captcha' => [
        'enabled' => false,
        'site_key' => '',
        'secret_key' => '',
        'attempts' => 20,
    ],

    // Security headers, request checks, safe database logs and error pages.
    'http' => [
        // Route names of the pages that show a CAPTCHA, or ['*'] for an app with one page.
        'captcha_on' => [],
        // 'secure' sends HSTS over HTTPS only, 'always' also behind a server that hides HTTPS from PHP.
        'hsts' => 'secure',
    ],
];
