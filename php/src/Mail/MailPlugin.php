<?php

declare(strict_types=1);

namespace Trawis\Base\Mail;

use Illuminate\Support\ServiceProvider;

final class MailPlugin extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TextMail::class);
    }
}
