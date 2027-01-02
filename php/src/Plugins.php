<?php

declare(strict_types=1);

namespace Trawis\Base;

use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Trawis\Base\Accounts\AccountsPlugin;
use Trawis\Base\Audit\AuditPlugin;
use Trawis\Base\Backup\BackupPlugin;
use Trawis\Base\Captcha\CaptchaPlugin;
use Trawis\Base\Cron\CronPlugin;
use Trawis\Base\Http\HttpPlugin;
use Trawis\Base\Locale\LocalePlugin;
use Trawis\Base\Mail\MailPlugin;
use Trawis\Base\Privacy\PrivacyPlugin;
use Trawis\Base\Pwa\PwaPlugin;
use Trawis\Base\Status\StatusPlugin;
use Trawis\Base\Ui\UiPlugin;

final class Plugins
{
    /** @return array<string, class-string<ServiceProvider>> plugin name => its service provider */
    public static function all(): array
    {
        return [
            'accounts' => AccountsPlugin::class,
            'audit' => AuditPlugin::class,
            'backup' => BackupPlugin::class,
            'captcha' => CaptchaPlugin::class,
            'cron' => CronPlugin::class,
            'http' => HttpPlugin::class,
            'locale' => LocalePlugin::class,
            'mail' => MailPlugin::class,
            'privacy' => PrivacyPlugin::class,
            'pwa' => PwaPlugin::class,
            'status' => StatusPlugin::class,
            'ui' => UiPlugin::class,
        ];
    }

    /**
     * @param  array<int, string>  $names
     * @return list<class-string<ServiceProvider>>
     */
    public static function providers(array $names): array
    {
        $all = self::all();
        $unknown = array_diff($names, array_keys($all));
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown plugin in config/base.php: '.implode(', ', $unknown).'.');
        }

        return array_values(array_intersect_key($all, array_flip($names)));
    }
}
