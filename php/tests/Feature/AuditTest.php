<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Tests\TestCase;

final class AuditTest extends TestCase
{
    use RefreshDatabase;

    protected array $base = ['plugins' => ['audit'], 'audit' => ['keep_days' => 30]];

    public function test_an_entry_names_the_signed_in_person_the_subject_and_the_change(): void
    {
        config(['app.timezone' => 'Europe/Zagreb']);
        $this->travelTo('2027-01-05 10:00:00');
        $this->actingAs((new User)->forceFill(['id' => 7]));
        (new Audit)->record('team.hide', 'team', '1010000-0000001', ['name' => 'Tim č']);
        (new Audit)->record('settings.change', viewingAs: 9);
        [$second, $first] = (new Audit)->latest();
        self::assertSame(['team.hide', 'team', '1010000-0000001', '7', ['name' => 'Tim č']], [$first['action'], $first['subject_type'], $first['subject_id'], (string) $first['actor_id'], $first['details']]);
        self::assertSame(['9', []], [(string) $second['viewing_as'], $second['details']]);
        self::assertSame('2027-01-05 10:00:00', $first['happened_at']);
        self::assertSame([$first['id']], array_column((new Audit)->latest(10, $second['id']), 'id'));
    }

    public function test_secrets_are_refused_also_deep_inside(): void
    {
        foreach ([['password' => 'x'], ['member' => ['lozinka' => 'x']], ['a' => ['b' => ['reset_token' => 'x']]]] as $details) {
            try {
                (new Audit)->record('account.change', details: $details);
                self::fail('A secret was accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertStringNotContainsString('"x"', $error->getMessage());
            }
        }
        self::assertSame(0, DB::table('base_audit')->count());
    }

    public function test_an_entry_disappears_with_a_failed_change(): void
    {
        try {
            DB::transaction(static function (): void {
                (new Audit)->record('team.hide');
                throw new RuntimeException('failed');
            });
        } catch (RuntimeException) {
        }
        self::assertSame([], (new Audit)->latest());
    }

    public function test_old_entries_are_deleted(): void
    {
        $this->travelTo('2027-01-01 10:00:00');
        (new Audit)->record('old.entry');
        $this->travelTo('2027-02-01 10:00:00');
        (new Audit)->record('new.entry');
        config(['base.audit.keep_days' => null]);
        self::assertSame(0, (new Audit)->prune());
        config(['base.audit.keep_days' => 30]);
        self::assertSame(1, (new Audit)->prune());
        self::assertSame(['new.entry'], array_column((new Audit)->latest(), 'action'));
    }
}
