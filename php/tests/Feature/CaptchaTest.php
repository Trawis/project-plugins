<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Trawis\Base\Captcha\Turnstile;
use Trawis\Base\Tests\TestCase;

final class CaptchaTest extends TestCase
{
    protected array $base = ['plugins' => ['captcha'], 'captcha' => ['enabled' => true, 'site_key' => 'site', 'secret_key' => 'secret']];

    public function test_a_valid_answer_is_accepted_once_the_provider_confirms_it(): void
    {
        $this->provider(['success' => true, 'hostname' => 'app.example.test', 'action' => 'login']);
        self::assertTrue($this->verify());
        Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify' && $request['secret'] === 'secret' && $request['response'] === 'token');
    }

    public function test_answers_for_another_site_or_form_and_failed_answers_are_refused(): void
    {
        foreach ([['success' => false], ['hostname' => 'evil.example.test'], ['action' => 'recovery'], ['hostname' => null], ['action' => null]] as $change) {
            self::assertFalse(Turnstile::accepts($change + ['success' => true, 'hostname' => 'app.example.test', 'action' => 'login'], 'app.example.test', 'login'));
        }
        self::assertTrue(Turnstile::accepts(['success' => true, 'hostname' => 'APP.example.test.', 'action' => 'login'], 'app.example.test', 'login'));
        self::assertFalse(Turnstile::accepts(['success' => true, 'hostname' => '', 'action' => 'login'], '', 'login'));
    }

    public function test_a_provider_failure_refuses_the_visitor(): void
    {
        Http::fake(['*' => Http::sequence()->push('error', 500)->push('not json')->pushFailedConnection()]);
        foreach (range(1, 3) as $ignored) {
            self::assertFalse($this->verify());
        }
    }

    public function test_a_malformed_answer_never_reaches_the_provider(): void
    {
        Http::fake();
        foreach ([null, '', ['x'], str_repeat('a', 2049), "a\nb"] as $token) {
            self::assertFalse($this->verify($token));
        }
        Http::assertNothingSent();
    }

    public function test_checks_are_limited_per_address_and_form(): void
    {
        config(['base.captcha.attempts' => 2]);
        $this->provider(['success' => true, 'hostname' => 'app.example.test', 'action' => 'login']);
        self::assertTrue($this->verify());
        self::assertTrue($this->verify());
        self::assertFalse($this->verify());
        self::assertTrue($this->verify(ip: '192.0.2.2'));
    }

    public function test_a_disabled_check_accepts_everyone_and_shows_nothing(): void
    {
        config(['base.captcha.enabled' => false]);
        Http::fake();
        self::assertTrue($this->verify(null));
        self::assertSame('', $this->app->make(Turnstile::class)->siteKey());
        Http::assertNothingSent();
    }

    public function test_missing_keys_refuse_everyone_instead_of_letting_them_through(): void
    {
        config(['base.captcha.secret_key' => '']);
        self::assertFalse($this->verify());
    }

    /** @param  array<string, mixed>  $answer */
    private function provider(array $answer): void
    {
        Http::fake(['*' => Http::response($answer)]);
    }

    private function verify(mixed $token = 'token', string $ip = '192.0.2.1'): bool
    {
        return $this->app->make(Turnstile::class)->verify($token, 'login', $ip);
    }
}
