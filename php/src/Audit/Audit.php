<?php

declare(strict_types=1);

namespace Trawis\Base\Audit;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Who changed what and when. Written through the app's own connection, so an entry made inside a transaction
 * disappears together with a change that failed.
 */
class Audit
{
    /** Names that must never reach the log, also not deep inside the details. */
    private const SECRET = '/pass|lozink|token|secret|tajn|private_?key|endpoint|cookie/i';

    /** @param  array<string, mixed>  $details  what changed; never passwords, tokens or whole forms */
    public function record(string $action, ?string $subjectType = null, string|int|null $subjectId = null, array $details = [], string|int|null $actorId = null, string|int|null $viewingAs = null): void
    {
        if (! preg_match('/^[a-z][a-z0-9_.]{1,63}$/D', $action)) {
            throw new InvalidArgumentException('Invalid audit action.');
        }
        self::refuseSecrets($details);
        DB::table('base_audit')->insert([
            'happened_at' => now('UTC')->toDateTimeString(),
            'actor_id' => $actorId ?? Auth::guard(config('base.accounts.guard'))->id(),
            'viewing_as' => $viewingAs,
            'action' => $action,
            'subject_type' => $subjectType === null ? null : Str::limit($subjectType, 40, ''),
            'subject_id' => $subjectId === null ? null : Str::limit((string) $subjectId, 64, ''),
            'details' => $details === [] ? null : json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * For the plugins of the base: writes an entry only in apps that use the log.
     *
     * @param  array<string, mixed>  $details
     */
    public static function note(string $action, ?string $subjectType = null, string|int|null $subjectId = null, array $details = [], string|int|null $actorId = null): void
    {
        if (in_array('audit', (array) config('base.plugins'), true)) {
            app(self::class)->record($action, $subjectType, $subjectId, $details, $actorId);
        }
    }

    /**
     * The newest entries first.
     *
     * @return list<array{id: int, happened_at: string, actor_id: ?string, viewing_as: ?string, action: string, subject_type: ?string, subject_id: ?string, details: array<string, mixed>}>
     */
    public function latest(int $limit = 50, ?int $before = null): array
    {
        return array_values(DB::table('base_audit')->when($before !== null, static fn ($query) => $query->where('id', '<', $before))
            ->orderByDesc('id')->limit(max(1, min(200, $limit)))->get()
            ->map(static function (mixed $entry): array {
                $entry = (array) $entry;

                return ['id' => (int) $entry['id'], 'details' => (array) json_decode((string) ($entry['details'] ?? '[]'), true)] + $entry;
            })->all());
    }

    /** Deletes entries older than "audit.keep_days"; null keeps everything. */
    public function prune(): int
    {
        $days = config('base.audit.keep_days');

        return $days === null ? 0 : DB::table('base_audit')->where('happened_at', '<', now('UTC')->subDays((int) $days)->toDateTimeString())->delete();
    }

    /** @param  array<array-key, mixed>  $details */
    private static function refuseSecrets(array $details): void
    {
        foreach ($details as $name => $value) {
            if (is_string($name) && preg_match(self::SECRET, $name)) {
                throw new InvalidArgumentException('The audit log must not contain "'.$name.'".');
            }
            if (is_array($value)) {
                self::refuseSecrets($value);
            }
        }
    }
}
