<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Http\RequestRefused;
use Trawis\Base\Privacy\Notice;
use Trawis\Base\Privacy\PersonalDataRequests;
use Trawis\Base\Tests\Fixtures\FixtureData;
use Trawis\Base\Tests\Fixtures\FixtureNotice;
use Trawis\Base\Tests\TestCase;

final class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected array $base = ['plugins' => ['accounts', 'audit', 'captcha', 'mail', 'privacy'], 'privacy' => ['notice' => FixtureNotice::class, 'layout' => 'plain', 'data' => FixtureData::class]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['view.paths' => [dirname(__DIR__).'/Fixtures/views'], 'app.locale' => 'hr']);
        app()->setLocale('hr');
        FixtureData::$refuse = false;
        Schema::create('people', static function ($table): void {
            $table->id();
            $table->string('name');
        });
        DB::table('people')->insert([['id' => 1, 'name' => 'Ana'], ['id' => 2, 'name' => 'Luka']]);
        foreach ([1, 2] as $person) {
            DB::table('base_account_links')->insert(['account_id' => (string) $person, 'purpose' => 'recovery', 'token_hash' => str_repeat((string) $person, 64), 'stamp' => 'x', 'expires_at' => now(), 'created_at' => now()]);
            app(Audit::class)->record('member.save', 'account', $person, ['name' => 'Before '.$person], actorId: 2);
        }
        app(Audit::class)->record('note.save', 'note', 1, ['day' => '2027-01-04'], actorId: 1);
    }

    public function test_the_notice_is_a_draft_until_every_detail_is_right(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('[name of the controller]')->assertSee('[e-mail address]')->assertSee('Nacrt');
        config(['base.privacy.details' => ['controller' => 'Primjer <b>d.o.o.</b>', 'contact' => 'not an address']]);
        self::assertSame(['PRIVACY_CONTACT'], app(Notice::class)->missing());
        config(['base.privacy.details.contact' => 'info@example.test']);
        self::assertSame([], app(Notice::class)->missing());
        $this->get('/privacy')->assertSee('Primjer <b>d.o.o.</b>')->assertSee('info@example.test')->assertDontSee('Nacrt');
        config(['base.privacy.details.controller' => '[your name]']);
        self::assertSame(['PRIVACY_CONTROLLER'], app(Notice::class)->missing());
    }

    public function test_a_copy_holds_the_persons_data_and_changes_only(): void
    {
        $response = app(PersonalDataRequests::class)->copy('1');
        self::assertStringContainsString('attachment; filename="moji-podaci-', (string) $response->headers->get('Content-Disposition'));
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('Željka', (string) $response->getContent());
        self::assertSame(['note.save'], array_column($response->getData(true)['changes'], 'action'));
        self::assertStringNotContainsString('Before', (string) $response->getContent());
        self::assertSame(1, DB::table('base_audit')->where('action', 'privacy.copy')->count());
    }

    public function test_removal_clears_links_and_names_in_the_log_of_this_person_only(): void
    {
        app(PersonalDataRequests::class)->remove('1');
        self::assertSame(['Removed', 'Luka'], DB::table('people')->orderBy('id')->pluck('name')->all());
        self::assertSame(['2'], DB::table('base_account_links')->pluck('account_id')->map(strval(...))->all());
        $log = DB::table('base_audit')->orderBy('id')->pluck('details')->all();
        self::assertSame([null, '{"name":"Before 2"}', '{"day":"2027-01-04"}', null], $log);
        self::assertSame(1, DB::table('base_audit')->where('action', 'privacy.remove')->where('subject_id', '1')->count());
    }

    public function test_a_refused_removal_changes_nothing(): void
    {
        FixtureData::$refuse = true;
        try {
            app(PersonalDataRequests::class)->remove('1');
            self::fail('The removal must be refused.');
        } catch (RequestRefused $refused) {
            self::assertSame('account_active', $refused->getMessage());
        }
        self::assertSame('Ana', DB::table('people')->value('name'));
        self::assertSame(2, DB::table('base_account_links')->count());
        self::assertSame('{"name":"Before 1"}', DB::table('base_audit')->orderBy('id')->value('details'));
    }

    public function test_an_app_without_data_class_is_told_so(): void
    {
        config(['base.privacy.data' => null]);
        $this->expectException(LogicException::class);
        app(PersonalDataRequests::class)->copy('1');
    }
}
