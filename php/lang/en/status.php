<?php

declare(strict_types=1);

return [
    'title' => 'System status',
    'warnings' => 'Warnings',
    'no_warnings' => 'No warnings.',
    'warning' => [
        'task_never' => 'The task “:task” has never run. Check that cron is set up on the hosting.',
        'task_late' => 'The task “:task” is late. Check that cron runs on the hosting.',
        'task_failed' => 'The task “:task” failed. Look for the reason among the recent errors.',
        'debug' => 'Development mode is on. Set APP_DEBUG to false in the .env file.',
        'mail' => 'The e-mail settings are incomplete. Check SMTP_* and MAIL_FROM in the .env file.',
        'push_math' => 'Switch on the PHP extension GMP or BCMath to send push messages faster.',
        'proxy' => 'Visitors come through a proxy (for example Cloudflare), and the app sees only its address :address. So everybody shares one limit of attempts. Write TRUSTED_PROXIES=cloudflare or the address of the proxy into .env.',
        'disk' => 'Only :size MB are left on the disk.',
    ],
    'tasks' => 'Scheduled tasks',
    'task' => ['name' => 'Task', 'state' => 'State', 'started' => 'Last start', 'succeeded' => 'Last success'],
    'mail' => [
        'title' => 'E-mail',
        'help' => 'The test message goes to the address of your account.',
        'send' => 'Send a test message',
        'sent' => 'The test message for :address was handed to the mail server. Check the spam folder too.',
    ],
    'errors' => 'Recent errors',
    'errors_help' => 'Entered values and addresses are hidden. The full entry is in the private log files.',
    'no_errors' => 'There are no errors in the log.',
    'log' => ['title' => 'Change log', 'empty' => 'No entries yet.', 'when' => 'Time', 'who' => 'Who', 'what' => 'Action', 'about' => 'About', 'nobody' => 'The app'],
    'versions' => 'Versions',
    'version' => ['base' => 'Shared base', 'laravel' => 'Laravel', 'php' => 'PHP', 'database' => 'Database'],
];
