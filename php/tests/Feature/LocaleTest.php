<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\Translator;
use PHPUnit\Framework\Attributes\DataProvider;
use Trawis\Base\Locale\BrowserTexts;
use Trawis\Base\Locale\CroatianHolidays;
use Trawis\Base\Locale\Dates;
use Trawis\Base\Tests\TestCase;

final class LocaleTest extends TestCase
{
    protected array $base = ['plugins' => ['locale'], 'locale' => ['available' => ['hr', 'en'], 'browser' => ['ui']]];

    protected function setUp(): void
    {
        parent::setUp();
        Lang::addLines(['ui.teams' => ':count tim|:count tima|:count timova', 'secret.key' => 'only for PHP'], 'hr');
        Lang::addLines(['ui.teams' => ':count team|:count teams'], 'en');
        Route::get('/language', static fn (): string => app()->getLocale());
    }

    /** @return iterable<string, array{?string, ?string, string}> */
    public static function visitors(): iterable
    {
        yield 'nothing known' => [null, null, 'hr'];
        yield 'browser language' => [null, 'en-GB,en;q=0.8', 'en'];
        yield 'browser prefers an unavailable language' => [null, 'de,en;q=0.5', 'en'];
        yield 'only unavailable languages' => [null, 'de,fr;q=0.5', 'hr'];
        yield 'saved choice wins' => ['hr', 'en', 'hr'];
        yield 'invalid choice is ignored' => ['../../etc', 'en', 'en'];
    }

    #[DataProvider('visitors')]
    public function test_the_language_follows_the_visitor(?string $saved, ?string $browser, string $expected): void
    {
        $response = $this->withUnencryptedCookies(array_filter(['language' => $saved]))->get('/language', ['Accept-Language' => (string) $browser]);
        $response->assertSeeText($expected);
        self::assertStringContainsString('Accept-Language', (string) $response->headers->get('Vary'));
    }

    public function test_an_app_with_one_language_ignores_the_browser(): void
    {
        config(['base.locale.available' => ['hr']]);
        $this->get('/language', ['Accept-Language' => 'en'])->assertSeeText('hr')->assertHeaderMissing('Vary');
    }

    public function test_the_page_gets_only_the_public_texts_and_asks_again_cheaply(): void
    {
        $response = $this->get('/base/texts/hr.json')->assertOk()->assertExactJson(['ui' => ['teams' => ':count tim|:count tima|:count timova']]);
        $this->get('/base/texts/hr.json', ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
        $this->get('/base/texts/de.json')->assertNotFound();
        $this->get('/base/locale.js')->assertOk()->assertSee('export function translator', false);
    }

    public function test_the_address_of_the_texts_changes_with_them(): void
    {
        $address = BrowserTexts::url('hr');
        self::assertStringContainsString('immutable', (string) $this->get($address)->assertOk()->headers->get('Cache-Control'));
        app('translator')->addLines(['ui.new' => 'Novo'], 'hr');
        self::assertNotSame($address, BrowserTexts::url('hr'));
        self::assertStringNotContainsString('immutable', (string) $this->get($address)->assertOk()->headers->get('Cache-Control'));
    }

    public function test_laravel_rules_speak_croatian_and_every_rule_is_translated(): void
    {
        $this->app->setLocale('hr');
        self::assertSame('Polje „lozinka” je obvezno.', Validator::make([], ['password' => 'required'])->errors()->first());
        $english = (array) require dirname((string) (new \ReflectionClass(Translator::class))->getFileName()).'/lang/en/validation.php';
        $croatian = (array) trans('validation');
        unset($english['custom'], $english['attributes']);
        self::assertSame([], array_diff_key($english, $croatian));
        foreach ($english as $rule => $text) {
            self::assertSame(is_array($text) ? array_keys($text) : true, is_array($text) ? array_keys((array) $croatian[$rule]) : is_string($croatian[$rule]), $rule);
        }
    }

    public function test_dates_follow_the_language_and_the_shown_time_zone(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->app->setLocale('hr');
        self::assertSame('05.01.2027.', Dates::date('2027-01-05'));
        self::assertSame('01/2027', Dates::month('2027-01-01'));
        self::assertSame('01.01.2027. 00:30', Dates::dateTime('2026-12-31 23:30:00'));
        self::assertSame('01.01.2027.', Dates::day('2026-12-31 23:30:00'));
        // Summer and winter time: the same stored hour is shown one hour apart.
        self::assertSame('25.10.2026. 02:30', Dates::dateTime('2026-10-25 00:30:00'));
        self::assertSame('25.10.2026. 02:30', Dates::dateTime('2026-10-25T01:30:00+00:00'));
        $this->app->setLocale('en');
        self::assertSame('05/01/2027', Dates::date('2027-01-05'));
    }

    public function test_a_wrong_date_is_shown_as_a_dash(): void
    {
        foreach (['2027-02-30', '05.01.2027.', '', null, ['x']] as $value) {
            self::assertSame('—', Dates::date($value));
        }
        self::assertSame('—', Dates::month('2027-13'));
        foreach (['2027-02-30 10:00:00', '2027-01-01 25:00:00', 'yesterday-ish', ''] as $value) {
            self::assertSame('—', Dates::dateTime($value));
            self::assertSame('—', Dates::day($value));
        }
    }

    public function test_croatian_holidays_include_the_moving_ones(): void
    {
        $days = CroatianHolidays::inYear(2027);
        self::assertSame(['easter_sunday'], $days['2027-03-28']);
        self::assertSame(['corpus_christi'], $days['2027-05-27']);
        self::assertArrayNotHasKey('2024-05-03', CroatianHolidays::inYear(2024));
        self::assertSame(['2026-12-25', '2026-12-26', '2027-01-01'], array_keys(CroatianHolidays::between('2026-12-24', '2027-01-05')));
        $this->app->setLocale('hr');
        // Two holidays on one day.
        self::assertSame('Dan državnosti i Tijelovo', CroatianHolidays::name(CroatianHolidays::inYear(2024)['2024-05-30']));
        self::assertSame('Božić', CroatianHolidays::name(['christmas_day']));
        self::assertSame('Christmas Day', CroatianHolidays::name(['christmas_day'], 'en'));
    }
}
