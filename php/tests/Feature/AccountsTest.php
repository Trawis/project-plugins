<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Trawis\Base\Accounts\AccountLinks;
use Trawis\Base\Accounts\Accounts;
use Trawis\Base\Accounts\Invitations;
use Trawis\Base\Accounts\KnownBrowser;
use Trawis\Base\Accounts\PasswordRefused;
use Trawis\Base\Accounts\Passwords;
use Trawis\Base\Accounts\Recovery;
use Trawis\Base\Accounts\SignIn;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Mail\MailFailure;
use Trawis\Base\Mail\TextMail;
use Trawis\Base\Tests\Fixtures\Person;
use Trawis\Base\Tests\TestCase;

final class AccountsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'dobra lozinka';

    protected array $base = ['plugins' => ['accounts', 'audit', 'captcha', 'mail'], 'accounts' => ['model' => Person::class, 'active' => 'is_active', 'ends_session' => ['role'], 'invitations' => true, 'pages' => ['layout' => 'plain', 'sign_in' => '/sign-in']]];

    private TextMail $mail;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('people', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('email')->unique();
            $table->string('password_hash')->nullable();
            $table->string('role')->default('member');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        config(['view.paths' => [dirname(__DIR__).'/Fixtures/views'], 'auth.providers.users.model' => Person::class, 'app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->app->forgetInstance('view.finder');
        $this->app['view']->getFinder()->addLocation(dirname(__DIR__).'/Fixtures/views');
        $this->app->setLocale('hr');
        $this->mail = new class extends TextMail
        {
            /** @var list<array{string, string}> */
            public array $sent = [];

            public ?MailFailure $failure = null;

            public bool $on = true;

            public function enabled(): bool
            {
                return $this->on;
            }

            public function send(string $to, string $subject, string $body): ?MailFailure
            {
                if ($this->failure === null) {
                    $this->sent[] = [$to, $body];
                }

                return $this->failure;
            }
        };
        $this->app->instance(TextMail::class, $this->mail);
    }

    /** @param  Router  $router */
    protected function defineRoutes($router): void
    {
        $router->post('/sign-in', static fn (SignIn $signIn): string => $signIn->attempt((string) request('email'), (string) request('password'), request('captcha'))->value)->middleware('web');
        $router->get('/me', static fn (): string => (string) auth()->user()?->getAttribute('email'))->middleware(['web', 'base.signed-in']);
        $router->post('/password', static function (Accounts $accounts): string {
            $accounts->changePassword(auth()->user(), (string) request('current'), request('password'), request('password'));

            return 'changed';
        })->middleware(['web', 'base.signed-in']);
    }

    private function person(string $email = 'ana@example.test', ?string $password = self::PASSWORD, bool $active = true): Person
    {
        return Person::query()->create(['email' => $email, 'password_hash' => $password === null ? null : password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), 'is_active' => $active]);
    }

    private function signIn(string $email = 'ana@example.test', string $password = self::PASSWORD, string $ip = '192.0.2.1'): string
    {
        return (string) $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/sign-in', ['email' => $email, 'password' => $password])->getContent();
    }

    private function me(): TestResponse
    {
        // Each request of a browser loads the account again.
        $this->app['auth']->forgetGuards();

        return $this->getJson('/me');
    }

    private function token(): string
    {
        self::assertMatchesRegularExpression('/#token=[a-f0-9]{64}/', (string) end($this->mail->sent)[1]);

        return AccountLinks::token(preg_match('/https?:\S+/', (string) end($this->mail->sent)[1], $m) ? $m[0] : '');
    }

    public function test_a_right_password_signs_in_with_a_new_session_and_a_stronger_hash(): void
    {
        $person = $this->person();
        $this->startSession();
        $before = session()->getId();
        self::assertSame('ok', $this->signIn(' ANA@example.test '));
        self::assertNotSame($before, session()->getId());
        $this->me()->assertOk()->assertSee('ana@example.test');
        self::assertTrue(password_verify(self::PASSWORD, (string) $person->fresh()?->password_hash));
        self::assertSame(['sign_in', $person->id], [(new Audit)->latest()[0]['action'], (new Audit)->latest()[0]['actor_id']]);
    }

    public function test_unknown_wrong_and_inactive_get_the_same_answer(): void
    {
        $this->person();
        $this->person('off@example.test', active: false);
        $this->person('waiting@example.test', null);
        foreach ([['ana@example.test', 'kriva lozinka'], ['nobody@example.test', self::PASSWORD], ['off@example.test', self::PASSWORD], ['waiting@example.test', ''], ["ana\0@example.test", self::PASSWORD], ['ana@example.test', self::PASSWORD."\0"], ['ana@example.test', str_repeat('a', 73)]] as [$email, $password]) {
            self::assertSame('refused', $this->signIn($email, $password, '192.0.2.'.random_int(2, 250)));
        }
        $this->me()->assertUnauthorized();
        $this->get('/me')->assertRedirect('/sign-in');
    }

    public function test_attempts_are_limited_per_address_and_account_and_success_starts_again(): void
    {
        $this->person();
        foreach (range(1, 5) as $ignored) {
            self::assertSame('refused', $this->signIn(password: 'kriva lozinka'));
        }
        self::assertSame('too_many', $this->signIn());
        self::assertSame('ok', $this->signIn(ip: '192.0.2.2'));
        foreach (range(3, 22) as $last) {
            $this->signIn(password: 'kriva lozinka', ip: '192.0.2.'.$last);
        }
        self::assertSame('too_many', $this->signIn(ip: '192.0.2.99'));
        $this->travel(16)->minutes();
        self::assertSame('ok', $this->signIn(ip: '192.0.2.99'));
    }

    public function test_a_known_browser_signs_in_while_others_try_passwords(): void
    {
        $person = $this->person();
        $signedIn = $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->post('/sign-in', ['email' => 'ana@example.test', 'password' => self::PASSWORD]);
        $name = KnownBrowser::name('ana@example.test');
        $cookie = $signedIn->getCookie($name);
        self::assertNotNull($cookie);
        self::assertTrue($cookie->isHttpOnly());
        self::assertStringNotContainsString('ana', $name);
        foreach (range(3, 22) as $last) {
            $this->signIn(password: 'kriva lozinka', ip: '192.0.2.'.$last);
        }
        self::assertSame('too_many', $this->signIn(ip: '192.0.2.99'));
        // Made up, or from the browser of another account.
        foreach ([str_repeat('a', 32).'.'.str_repeat('b', 64), 'x', str_replace('.', '', (string) $cookie->getValue())] as $value) {
            $this->withCookie($name, $value);
            self::assertSame('too_many', $this->signIn(ip: '192.0.2.98'));
        }
        $this->withCookie($name, (string) $cookie->getValue());
        self::assertSame('ok', $this->signIn(ip: '192.0.2.99'));
        // It has its own limit, on every address.
        foreach (range(1, 5) as $last) {
            self::assertSame('refused', $this->signIn(password: 'kriva lozinka', ip: '198.51.100.'.$last));
        }
        self::assertSame('too_many', $this->signIn(ip: '198.51.100.9'));
        $actions = array_column((new Audit)->latest(200), 'action');
        self::assertSame([25, 1, 2], [count(array_keys($actions, 'sign_in.refused')), count(array_keys($actions, 'sign_in.locked')), count(array_keys($actions, 'sign_in'))]);
        self::assertSame([$person->id], array_values(array_unique(array_column((new Audit)->latest(200), 'subject_id'))));
    }

    public function test_an_unknown_address_is_never_recorded(): void
    {
        $this->signIn('moja-lozinka@example.test', 'x');
        self::assertSame([], (new Audit)->latest());
    }

    /** @return list<array{string, bool}> */
    public static function newPasswords(): array
    {
        return [['password', true], ['12345678', true], ['Lozinka1', true], ['lozinka2027!', true], ['aaaaaaaab', true], ['ana.horvat1', true], ['AnaHorvat', true], ['ana.horvat@example.test', true], ['Bilješke2027', true],
            ['zagreb je lijep grad', false], ['lozinkaod9slova', false], ['konj baterija spajalica', false], ['anahorvatjenajbolja', false]];
    }

    #[DataProvider('newPasswords')]
    public function test_common_passwords_and_ones_that_follow_from_the_account_are_refused(string $password, bool $refused): void
    {
        config(['app.name' => 'Bilješke']);
        try {
            Passwords::hash($password, $password, 'ana.horvat@example.test');
            self::assertFalse($refused, $password);
        } catch (PasswordRefused $problem) {
            self::assertSame([true, 'password_common'], [$refused, $problem->getMessage()], $password);
            self::assertStringContainsString('prva isprobava', $problem->text());
        }
    }

    public function test_an_earlier_common_password_still_signs_in(): void
    {
        $this->person(password: 'password');
        self::assertSame('ok', $this->signIn(password: 'password'));
    }

    public function test_the_page_answers_before_the_message_is_sent(): void
    {
        $this->person();
        $sent = null;
        Event::listen(RequestHandled::class, function () use (&$sent): void {
            $sent = count($this->mail->sent);
        });
        $this->post('/forgot-password', ['email' => 'ana@example.test'])->assertOk();
        self::assertSame([0, 1], [$sent, count($this->mail->sent)]);
    }

    public function test_an_unknown_address_takes_as_long_as_the_last_message(): void
    {
        Cache::put('base-recovery-seconds', 0.2, 60);
        $started = microtime(true);
        $this->app->make(Recovery::class)->request('nobody@example.test');
        self::assertGreaterThanOrEqual(0.2, microtime(true) - $started);
    }

    public function test_the_owner_hears_about_a_changed_password(): void
    {
        $this->person();
        $this->signIn();
        $this->app['auth']->forgetGuards();
        $this->post('/password', ['current' => self::PASSWORD, 'password' => 'sasvim druga'])->assertSee('changed');
        self::assertCount(1, $this->mail->sent);
        self::assertSame('ana@example.test', $this->mail->sent[0][0]);
        self::assertStringContainsString('promijenjena je', $this->mail->sent[0][1]);
        self::assertStringNotContainsString('sasvim druga', $this->mail->sent[0][1]);
        $this->mail->on = false;
        $this->app['auth']->forgetGuards();
        $this->post('/password', ['current' => 'sasvim druga', 'password' => 'opet neka nova'])->assertSee('changed');
        self::assertCount(1, $this->mail->sent);
    }

    public function test_refused_challenges_do_not_lock_the_account(): void
    {
        $this->person();
        config(['base.captcha' => ['enabled' => true, 'site_key' => 'site', 'secret_key' => 'secret', 'attempts' => 100], 'app.url' => 'https://app.example.test']);
        Http::fake(['*' => Http::response(['success' => false])]);
        foreach (range(1, 30) as $ignored) {
            self::assertSame('captcha', $this->signIn());
        }
        config(['base.captcha.enabled' => false]);
        self::assertSame('ok', $this->signIn());
    }

    public function test_changes_of_the_account_end_its_sessions(): void
    {
        foreach ([['role' => 'admin'], ['email' => 'nova@example.test'], ['is_active' => false], ['password_hash' => 'x']] as $i => $change) {
            $person = $this->person("person$i@example.test");
            self::assertSame('ok', $this->signIn("person$i@example.test"));
            $this->me()->assertOk();
            $person->forceFill($change)->save();
            $this->me()->assertUnauthorized();
            $this->me()->assertUnauthorized();
        }
    }

    public function test_a_changed_password_keeps_this_session_and_needs_the_current_one(): void
    {
        $person = $this->person();
        $this->signIn();
        $this->app['auth']->forgetGuards();
        $this->withoutExceptionHandling();
        foreach ([['kriva', 'nova dobra lozinka', 'password_current'], [self::PASSWORD, 'kratka', 'password_rules']] as [$current, $new, $code]) {
            try {
                $this->post('/password', ['current' => $current, 'password' => $new]);
                self::fail('A wrong change was accepted.');
            } catch (PasswordRefused $refused) {
                self::assertSame($code, $refused->getMessage());
                self::assertStringNotContainsString('base::', $refused->text());
            }
        }
        $this->post('/password', ['current' => self::PASSWORD, 'password' => 'nova dobra lozinka'])->assertOk();
        $this->withExceptionHandling();
        $this->me()->assertOk();
        self::assertTrue(password_verify('nova dobra lozinka', (string) $person->fresh()?->password_hash));
    }

    public function test_recovery_sends_a_link_that_works_once_and_ends_sessions(): void
    {
        $this->person();
        $this->signIn();
        $this->post('/forgot-password', ['email' => 'ana@example.test'])->assertOk()->assertSee('Ako račun postoji');
        $token = $this->token();
        self::assertStringNotContainsString($token, (string) json_encode(DB::table('base_account_links')->get()));
        $this->get('/reset-password')->assertOk()->assertSee('data-account-link-field', false)->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/reset-password', ['token' => $token, 'password' => 'nova dobra lozinka', 'password_confirmation' => 'drugačija lozinka'])->assertOk()->assertSee('Lozinka mora imati')->assertSee($token);
        // Without JavaScript the whole link is pasted.
        $this->post('/reset-password', ['token' => ' https://app.example.test/reset-password#token='.$token.' ', 'password' => 'nova dobra lozinka', 'password_confirmation' => 'nova dobra lozinka'])->assertRedirect('/sign-in');
        $this->me()->assertUnauthorized();
        self::assertSame('ok', $this->signIn(password: 'nova dobra lozinka'));
        $this->post('/reset-password', ['token' => $token, 'password' => 'treća dobra lozinka', 'password_confirmation' => 'treća dobra lozinka'])->assertOk()->assertSee('Poveznica nije valjana')->assertSee('Zatraži novu poveznicu')->assertDontSee('name="password"', false);
    }

    public function test_recovery_never_says_whether_an_address_is_known(): void
    {
        $this->person('off@example.test', active: false);
        $this->person('waiting@example.test', null);
        $answers = [];
        foreach (['nobody@example.test', 'off@example.test', 'waiting@example.test', 'not an address'] as $email) {
            $answers[] = preg_replace('/value="[^"]+"/', '', (string) $this->post('/forgot-password', ['email' => $email])->assertOk()->getContent());
        }
        self::assertCount(1, array_unique($answers));
        self::assertSame([], $this->mail->sent);
        $this->mail->on = false;
        $this->get('/forgot-password')->assertSee('Slanje e-pošte nije uključeno');
    }

    public function test_a_link_ends_with_time_a_new_link_and_a_changed_account(): void
    {
        $person = $this->person();
        $links = $this->app->make(AccountLinks::class);
        $recovery = $this->app->make(Recovery::class);
        $recovery->request('ana@example.test');
        $first = $this->token();
        $recovery->request('ana@example.test');
        $second = $this->token();
        self::assertFalse($links->usable(AccountLinks::RECOVERY, $first));
        self::assertTrue($links->usable(AccountLinks::RECOVERY, $second));
        self::assertFalse($links->usable(AccountLinks::INVITATION, $second));
        $this->travel(31)->minutes();
        self::assertFalse($links->usable(AccountLinks::RECOVERY, $second));
        self::assertSame(1, $links->prune());
        $recovery->request('ana@example.test');
        $third = $this->token();
        $person->forceFill(['email' => 'nova@example.test'])->save();
        self::assertFalse($links->usable(AccountLinks::RECOVERY, $third));
        self::assertCount(3, $this->mail->sent);
        $this->travelBack();
    }

    public function test_only_three_recovery_messages_are_sent_to_one_address(): void
    {
        $this->person();
        foreach (range(1, 5) as $ignored) {
            $this->app->make(Recovery::class)->request('ana@example.test');
        }
        self::assertCount(3, $this->mail->sent);
    }

    public function test_an_invitation_activates_the_account_and_a_failed_one_keeps_the_earlier_link(): void
    {
        $person = $this->person(password: null, active: false);
        $invitations = $this->app->make(Invitations::class);
        self::assertNull($invitations->send($person, 'Ana'));
        $first = $this->token();
        self::assertStringContainsString('Pozdrav Ana', $this->mail->sent[0][1]);
        $this->mail->failure = MailFailure::Connection;
        self::assertSame(MailFailure::Connection, $invitations->send($person, 'Ana'));
        self::assertFalse($invitations->accept($first.'x', self::PASSWORD, self::PASSWORD));
        $this->post('/activate', ['token' => $first, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertRedirect('/sign-in');
        self::assertSame('ok', $this->signIn());
        self::assertFalse($invitations->accept($first, self::PASSWORD, self::PASSWORD));
        $this->expectExceptionMessage('account_already_active');
        $invitations->send($person->fresh() ?? $person, 'Ana');
    }

    public function test_an_invitation_can_be_handed_over_or_replaced_by_the_administrator(): void
    {
        $person = $this->person(password: null, active: false);
        $invitations = $this->app->make(Invitations::class);
        $token = AccountLinks::token($invitations->link($person));
        self::assertTrue($this->app->make(AccountLinks::class)->usable(AccountLinks::INVITATION, $token));
        $lock = Cache::lock('base-invitation:'.$person->id, 60);
        $lock->get();
        try {
            $invitations->link($person);
            self::fail('Two links were issued at the same time.');
        } catch (RuntimeException $error) {
            self::assertSame('invitation_busy', $error->getMessage());
        }
        $lock->release();
        $invitations->activate($person->id, self::PASSWORD, self::PASSWORD);
        self::assertFalse($invitations->accept($token, 'druga dobra lozinka', 'druga dobra lozinka'));
        self::assertSame('ok', $this->signIn());
        self::assertSame(['account.activate', 'invitation.link'], array_slice(array_column((new Audit)->latest(), 'action'), 1));
    }

    public function test_an_account_that_changed_while_the_message_was_sent_gets_no_link(): void
    {
        $person = $this->person(password: null, active: false);
        $stale = $person->fresh() ?? $person;
        $person->forceFill(['email' => 'nova@example.test'])->save();
        try {
            $this->app->make(Invitations::class)->send($stale, 'Ana');
            self::fail('A link for the old address was stored.');
        } catch (RuntimeException $error) {
            self::assertSame('invitation_conflict', $error->getMessage());
        }
        self::assertFalse($this->app->make(AccountLinks::class)->usable(AccountLinks::INVITATION, $this->token()));
        self::assertSame([], (new Audit)->latest());
    }

    public function test_the_page_can_confirm_a_new_password_itself(): void
    {
        config(['base.accounts.pages.redirect' => false]);
        $this->person();
        $this->app->make(Recovery::class)->request('ana@example.test');
        $this->get('/reset-password')->assertSee('action="/reset-password"', false)->assertSee('src="/base/accounts.js"', false);
        $this->post('/reset-password', ['token' => $this->token(), 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertOk()->assertSee('Lozinka je promijenjena')->assertDontSee('name="password"', false)->assertSee('href="/sign-in"', false);
    }
}
