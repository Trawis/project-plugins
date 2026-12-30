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
];
