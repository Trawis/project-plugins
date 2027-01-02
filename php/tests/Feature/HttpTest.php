<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Mockery;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Trawis\Base\Http\RequestRefused;
use Trawis\Base\Http\SecurityHeaders;
use Trawis\Base\Http\TrustedProxies;
use Trawis\Base\Tests\TestCase;

final class HttpTest extends TestCase
{
    protected array $base = ['plugins' => ['http', 'captcha'], 'http' => ['captcha_on' => ['login']], 'captcha' => ['enabled' => true]];

    protected function tearDown(): void
    {
        // Kept in static properties of the framework.
        config(['base.http.proxies' => '']);
        TrustedProxies::register();
        Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);
        parent::tearDown();
    }

    /** @param  Router  $router */
    protected function defineRoutes($router): void
    {
        $router->get('/', static fn (): string => 'home')->name('home');
        $router->get('/login', static fn (): string => 'login')->name('login');
        $router->get('/fails', static fn () => throw new RuntimeException('boom'));
        $router->post('/change', static fn (): string => 'changed')->middleware(['base.origin', 'base.json']);
        $router->post('/api/checked', static fn () => request()->validate(['day' => 'required|date', 'name' => 'required']));
        $router->get('/api/{status}', static fn (int $status) => abort($status, 'Private detail', ['Retry-After' => '7']))->whereNumber('status');
        $router->get('/api/fails', static fn () => throw new RuntimeException('Private detail'));
        $router->get('/api/denied', static fn () => throw new AuthorizationException('Private detail'));
        $router->get('/api/refused', static fn () => throw RequestRefused::because(409, 'app_code'));
    }

    public function test_every_response_has_the_security_headers_also_errors(): void
    {
        foreach (['/' => 200, '/missing' => 404, '/fails' => 500] as $path => $status) {
            $response = $this->get($path)->assertStatus($status);
            foreach (['X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'DENY', 'Referrer-Policy' => 'no-referrer'] as $name => $value) {
                $response->assertHeader($name, $value);
            }
            $response->assertHeader('Content-Security-Policy', SecurityHeaders::policy(false));
        }
    }

    /** @return array<string, array{string, string, string, string}> setting, address of the connection, forwarded addresses, what the app sees */
    public static function visitors(): array
    {
        return [
            'nobody is trusted' => ['', '104.16.0.1', '198.51.100.7', '104.16.0.1'],
            'the CDN' => ['cloudflare', '104.16.0.1', '198.51.100.7', '198.51.100.7'],
            'the CDN over IPv6' => ['cloudflare', '2606:4700::1', '2001:db8::7', '2001:db8::7'],
            'somebody who claims to be another' => ['cloudflare', '198.51.100.9', '198.51.100.7', '198.51.100.9'],
            'a made-up address in front' => ['cloudflare', '104.16.0.1', '203.0.113.1, 198.51.100.7', '198.51.100.7'],
            'one more server' => ['10.0.0.1, cloudflare', '10.0.0.1', '198.51.100.7, 104.16.0.1', '198.51.100.7'],
            'nonsense in the setting' => ['all, *, 0.0.0.0/x', '198.51.100.9', '198.51.100.7', '198.51.100.9'],
        ];
    }

    #[DataProvider('visitors')]
    public function test_only_named_proxies_say_where_the_visitor_is(string $proxies, string $connection, string $forwarded, string $seen): void
    {
        config(['base.http.proxies' => $proxies]);
        TrustedProxies::register();
        Route::get('/address', static fn (): string => request()->ip().'|'.(TrustedProxies::mistaken(request()) ?? 'right').'|'.request()->getHost());
        $visitor = trim((string) last(explode(',', str_replace(', 104.16.0.1', '', $forwarded))));
        $server = ['REMOTE_ADDR' => $connection, 'HTTP_X_FORWARDED_FOR' => $forwarded, 'HTTP_X_FORWARDED_HOST' => 'evil.example.test', 'HTTP_CF_CONNECTING_IP' => $visitor];
        $this->withServerVariables($server)->get('/address')->assertContent($seen.'|'.($seen === $visitor ? 'right' : $seen).'|app.example.test');
    }

    public function test_only_a_page_with_a_challenge_may_load_the_provider(): void
    {
        $this->get('/login')->assertHeader('Content-Security-Policy', SecurityHeaders::policy(true));
        config(['base.captcha.enabled' => false]);
        $this->get('/login')->assertHeader('Content-Security-Policy', SecurityHeaders::policy(false));
        config(['base.captcha.enabled' => true, 'base.http.captcha_on' => ['*']]);
        $this->get('/')->assertHeader('Content-Security-Policy', SecurityHeaders::policy(true));
    }

    public function test_each_policy_rule_appears_once(): void
    {
        foreach ([false, true] as $captcha) {
            $rules = [];
            foreach (explode('; ', SecurityHeaders::policy($captcha)) as $rule) {
                [$name, $sources] = explode(' ', $rule, 2);
                self::assertArrayNotHasKey($name, $rules);
                $rules[$name] = $sources;
            }
            self::assertSame("'none'", $rules['frame-ancestors']);
            foreach (['script-src', 'connect-src', 'frame-src'] as $name) {
                self::assertSame($captcha, str_contains($rules[$name] ?? '', 'https://challenges.cloudflare.com'));
            }
        }
    }

    public function test_hsts_is_sent_over_https_or_when_the_server_hides_it(): void
    {
        $this->get('http://app.example.test/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://app.example.test/')->assertHeader('Strict-Transport-Security');
        config(['base.http.hsts' => 'always']);
        $this->get('http://app.example.test/')->assertHeader('Strict-Transport-Security');
    }

    /** @return iterable<string, array{array<string, string>, string, int}> */
    public static function changes(): iterable
    {
        $own = ['HTTP_ORIGIN' => 'https://app.example.test', 'CONTENT_TYPE' => 'application/json; charset=utf-8'];
        yield 'own address' => [$own, '{}', 200];
        yield 'no origin' => [['HTTP_ORIGIN' => ''] + $own, '{}', 403];
        yield 'other site' => [['HTTP_ORIGIN' => 'https://evil.example.test'] + $own, '{}', 403];
        yield 'a longer own address' => [['HTTP_ORIGIN' => 'https://app.example.test.evil.test'] + $own, '{}', 403];
        yield 'a form' => [['CONTENT_TYPE' => 'text/plain'] + $own, '{}', 415];
        yield 'too large' => [$own, str_repeat(' ', 65537), 413];
        yield 'too large with a false length' => [['CONTENT_LENGTH' => '2'] + $own, str_repeat(' ', 65537), 413];
    }

    /** @param  array<string, string>  $server */
    #[DataProvider('changes')]
    public function test_changes_must_come_from_the_app_as_small_json(array $server, string $body, int $status): void
    {
        $this->change($server, $body)->assertStatus($status);
    }

    public function test_database_errors_are_logged_without_what_people_entered(): void
    {
        $written = [];
        Log::shouldReceive('error')->with('Database query failed.', Mockery::capture($context))->times(3)->andReturnUsing(static function () use (&$written, &$context): void {
            $written[] = json_encode($context);
        });
        Route::get('/laravel', static fn () => DB::select('select * from missing where email = ?', ['ana@example.test']));
        Route::get('/pdo', static fn () => throw new RuntimeException('Saving failed', 0, new PDOException("Duplicate entry 'ana@example.test' for key 'email'")));
        $missing = new PDOException("Table 'app.settings' doesn't exist");
        $missing->errorInfo = ['42S02', 1146, ''];
        Route::get('/missing-table', static fn () => throw $missing);
        foreach (['/laravel', '/pdo', '/missing-table'] as $path) {
            $this->get($path)->assertStatus(500);
        }
        self::assertStringContainsString('select * from missing where email = ?', (string) $written[0]);
        self::assertStringContainsString('app.settings', (string) $written[2]);
        self::assertStringNotContainsString('ana@example.test', implode('', $written));
    }

    public function test_error_pages_use_the_language_of_the_app(): void
    {
        $this->app->setLocale('hr');
        $this->get('/missing')->assertSee('Stranica nije pronađena')->assertSee('lang="hr"', false);
        $this->app->setLocale('en');
        $this->get('/missing')->assertSee('Page not found')->assertDontSee('base::');
        $this->get('/fails')->assertSee('Something went wrong')->assertDontSee('boom');
    }

    /** @param  array<string, string>  $server */
    private function change(array $server, string $body): TestResponse
    {
        return $this->call('POST', '/change', server: $server, content: $body);
    }

    public function test_every_failed_api_request_has_a_code_and_a_text(): void
    {
        config(['base.http.api' => ['api/*'], 'app.debug' => true]);
        $expected = ['400' => [400, 'invalid_request'], '401' => [401, 'not_authenticated'], '403' => [403, 'not_allowed'], '404' => [404, 'not_found'], '413' => [413, 'request_too_large'],
            '418' => [418, 'request_failed'], '419' => [419, 'page_expired'], '429' => [429, 'rate_limited'], '500' => [500, 'request_failed'], '503' => [503, 'unavailable'], 'fails' => [500, 'request_failed'], 'denied' => [403, 'not_allowed'], 'missing' => [404, 'not_found']];
        foreach ($expected as $path => [$status, $code]) {
            $response = $this->get('/api/'.$path)->assertStatus($status)->assertJsonPath('code', $code);
            self::assertSame(['code', 'message'], array_keys((array) $response->json()));
            self::assertStringNotContainsString('Private', (string) $response->getContent());
            self::assertNotSame('', $response->json('message'));
        }
        $this->get('/api/429')->assertHeader('Retry-After', '7');
        $this->post('/api/404')->assertStatus(405)->assertJsonPath('code', 'method_not_allowed');
    }

    public function test_wrong_fields_are_named(): void
    {
        config(['base.http.api' => ['api/*']]);
        $response = $this->post('/api/checked', ['day' => 'x'])->assertStatus(422)->assertJsonPath('code', 'invalid');
        self::assertSame(['day', 'name'], array_keys((array) $response->json('errors')));
        self::assertStringStartsWith((string) $response->json('errors.day.0'), (string) $response->json('message'));
    }

    public function test_the_text_of_the_app_comes_first(): void
    {
        $this->getJson('/api/refused')->assertStatus(409)->assertExactJson(['code' => 'app_code', 'message' => __('base::errors.codes.request_failed')]);
        Lang::addLines(['errors.app_code' => 'Own text', 'errors.not_found' => 'Own missing'], app()->getLocale());
        $this->getJson('/api/refused')->assertJsonPath('message', 'Own text');
        $this->getJson('/missing')->assertJsonPath('message', 'Own missing');
    }

    public function test_pages_keep_their_error_pages(): void
    {
        config(['base.http.api' => ['api/*']]);
        self::assertStringContainsString('<!doctype html>', (string) $this->get('/missing')->assertNotFound()->getContent());
    }
}
