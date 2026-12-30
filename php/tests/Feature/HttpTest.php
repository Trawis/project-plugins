<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Mockery;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Trawis\Base\Http\SecurityHeaders;
use Trawis\Base\Tests\TestCase;

final class HttpTest extends TestCase
{
    protected array $base = ['plugins' => ['http', 'captcha'], 'http' => ['captcha_on' => ['login']], 'captcha' => ['enabled' => true]];

    /** @param  Router  $router */
    protected function defineRoutes($router): void
    {
        $router->get('/', static fn (): string => 'home')->name('home');
        $router->get('/login', static fn (): string => 'login')->name('login');
        $router->get('/fails', static fn () => throw new RuntimeException('boom'));
        $router->post('/change', static fn (): string => 'changed')->middleware(['base.origin', 'base.json']);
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
}
