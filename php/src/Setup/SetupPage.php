<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use Dotenv\Dotenv;
use PDOException;
use Throwable;
use Trawis\Base\Settings\AppUrl;

/** The page /install: one form without JavaScript, checked before anything is changed. */
final class SetupPage
{
    private const FIELDS = ['setup_code', 'app_name', 'url', 'driver', 'host', 'port', 'database', 'username', 'password', 'backup', 'admin_email', 'display_name', 'admin_password', 'admin_confirmation',
        'smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password', 'mail_from', 'pwa_enabled', 'push_enabled', 'captcha_enabled', 'captcha_site_key', 'captcha_secret_key', 'indexing_enabled'];

    private readonly SetupTexts $texts;

    private readonly bool $https;

    private readonly bool $local;

    /** @param  array<string, mixed>  $server */
    public function __construct(private readonly AppInstall $app, private readonly array $server)
    {
        $this->texts = new SetupTexts($app->language());
        $this->https = ! in_array(strtolower((string) ($server['HTTPS'] ?? '')), ['', 'off', '0'], true);
        $this->local = PHP_SAPI === 'cli-server' && in_array($server['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    }

    public function respond(): void
    {
        ini_set('display_errors', '0');
        $nonce = base64_encode(random_bytes(16));
        $this->headers($nonce);
        $method = (string) ($this->server['REQUEST_METHOD'] ?? 'GET');
        if (! $this->https && ! $this->local) {
            $this->refuse(403, 'https');

            return;
        }
        if (! in_array($method, ['GET', 'HEAD', 'POST'], true)) {
            header('Allow: GET, HEAD, POST');
            http_response_code(405);

            return;
        }
        $this->app->installation->forgetCompiledFiles();
        try {
            $state = $this->app->installation->state();
        } catch (SetupProblem $problem) {
            $this->refuse(503, $problem->key, $problem->detail);

            return;
        }
        if ($state->mode === SetupMode::Ready) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=UTF-8');
            echo $this->texts->get('done');

            return;
        }
        if ($this->app->installation->complete()) {
            require_once $this->app->installation->path('vendor/autoload.php');
        }
        $token = $this->token();
        if ($token === null) {
            $this->refuse(503, 'session');

            return;
        }
        $installer = new Installer($this->app, $this->texts);
        $visitor = ['url' => AppUrl::fromServer($this->server, $this->https), 'local' => $this->local, 'address' => (string) ($this->server['REMOTE_ADDR'] ?? '')];
        $rootWorks = $this->webRootWorks();
        $error = null;
        $askCode = ! $this->local && $state->installed === null && (! $state->configured || $state->unfinished);
        if ($askCode) {
            try {
                (new SetupCode($this->app->installation))->prepare();
            } catch (SetupProblem $problem) {
                $this->refuse(503, $problem->key, $problem->detail);

                return;
            }
        }
        if ($method === 'POST') {
            $refused = $this->refusal($token, $visitor['url']);
            if ($refused !== null) {
                http_response_code(403);
                $error = $this->texts->get($refused);
            } elseif (! $rootWorks) {
                http_response_code(503);
                $error = $this->texts->get('web_root');
            } else {
                try {
                    $state = $installer->apply($this->input(), $visitor);
                } catch (Throwable $problem) {
                    http_response_code($problem instanceof SetupProblem && in_array($problem->key, ['sign_in', 'too_many', 'setup_code'], true) ? 403 : 503);
                    $error = $this->explain($problem, $installer);
                }
            }
        }
        header('Content-Type: text/html; charset=UTF-8');
        if ($method === 'HEAD') {
            return;
        }
        $this->render(['state' => $state, 'error' => $error, 'token' => $token, 'nonce' => $nonce, 'missing' => $installer->missing(), 'checks' => $installer->checks, 'rootWorks' => $rootWorks, 'values' => $this->values($state, $visitor['url']), 'local' => $this->local, 'askCode' => $askCode]);
    }

    private function headers(string $nonce): void
    {
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'nonce-$nonce'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        if ($this->https) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    private function refuse(int $status, string $key, string $detail = ''): void
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $this->texts->get($key, ['detail' => $detail]);
    }

    /** A token against forms from other sites. The session belongs only to this page. */
    private function token(): ?string
    {
        session_name('setup');
        if (! @session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1, 'cookie_secure' => $this->https, 'cookie_samesite' => 'Strict', 'cookie_path' => '/install'])) {
            return null;
        }
        $_SESSION['token'] ??= bin2hex(random_bytes(32));
        $token = (string) $_SESSION['token'];

        return session_write_close() ? $token : null;
    }

    private function refusal(string $token, string $url): ?string
    {
        if (! is_string($_POST['_csrf'] ?? null) || ! hash_equals($token, $_POST['_csrf'])) {
            return 'expired';
        }
        $site = $this->server['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
        $origin = $this->server['HTTP_ORIGIN'] ?? 'null';
        // A page without a referrer sends "null"; the browser's own Sec-Fetch-Site still tells where the form was.
        $foreign = $site !== 'same-origin' || ($origin !== 'null' && AppUrl::canonical((string) $origin) !== $url);

        return $foreign && ! ($this->local && $site === 'same-origin') ? 'origin' : null;
    }

    private function webRootWorks(): bool
    {
        $actual = realpath((string) ($this->server['DOCUMENT_ROOT'] ?? ''));

        return $actual !== false && $actual === realpath($this->app->installation->path('public'));
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }

        return $input;
    }

    /** @return array<string, string> what the form shows again; never a password or a secret key */
    private function values(SetupState $state, string $url): array
    {
        $values = ['app_name' => $this->app->name(), 'url' => $url, 'driver' => 'mysql', 'host' => 'localhost', 'port' => '3306', 'smtp_port' => '587', 'smtp_encryption' => 'tls'];
        if ($state->configured && class_exists(Dotenv::class)) {
            try {
                $values['app_name'] = (Dotenv::parse((string) file_get_contents($this->app->installation->path('.env')))['APP_NAME'] ?? '') ?: $values['app_name'];
            } catch (Throwable) {
                // Shown as a problem when the form is sent.
            }
        }
        foreach (array_diff(self::FIELDS, ['setup_code', 'password', 'admin_password', 'admin_confirmation', 'smtp_password', 'captcha_secret_key', 'backup']) as $field) {
            if (is_string($_POST[$field] ?? null)) {
                $values[$field] = substr($_POST[$field], 0, 512);
            }
        }

        return $values;
    }

    private function explain(Throwable $problem, Installer $installer): string
    {
        [$key, $detail] = match (true) {
            $problem instanceof SetupProblem => [$problem->key, $problem->detail],
            $installer->stage === 'migrate' => ['migrate', ''],
            $problem instanceof PDOException => [SetupDatabase::problem($problem), ''],
            default => ['failed', ''],
        };
        // The log names the place, never the message: it can contain entered values.
        error_log('Setup failed: stage='.$installer->stage.' reason='.$key.($detail === '' ? '' : ' detail='.$detail).' type='.$problem::class.' at '.basename($problem->getFile()).':'.$problem->getLine()
            .($problem instanceof PDOException ? ' code='.SetupDatabase::code($problem) : ''));

        return $this->texts->get($key, ['detail' => $detail]);
    }

    /** @param  array<string, mixed>  $data */
    private function render(array $data): void
    {
        (function (array $data, SetupTexts $texts, AppInstall $app): void {
            extract($data);
            require __DIR__.'/page.php';
        })($data, $this->texts, $this->app);
    }
}
