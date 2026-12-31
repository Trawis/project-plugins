<?php

declare(strict_types=1);

namespace Trawis\Base\Privacy;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use LogicException;
use Trawis\Base\Audit\Audit;

/** Answers the two requests that every person may make: a copy of the own data, and its removal. The app checks who may ask. */
class PersonalDataRequests
{
    public function copy(string $account): JsonResponse
    {
        $data = ['app' => (string) config('app.name'), 'created_at' => now('UTC')->toIso8601ZuluString()] + $this->app()->copy($account);
        if ($this->uses('audit')) {
            $data['changes'] = DB::table('base_audit')->where('actor_id', $account)->orderBy('id')->get(['happened_at', 'action'])->map(static fn (mixed $entry): array => (array) $entry)->all();
        }
        Audit::note('privacy.copy', 'account', $account);

        return new JsonResponse($data, 200, [
            'Content-Disposition' => 'attachment; filename="'.__('base::privacy.file').'-'.now('UTC')->format('Y-m-d').'.json"',
            'Cache-Control' => 'no-store, private',
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** The change log keeps who did what under the account's number, which no longer leads to a person. */
    public function remove(string $account): void
    {
        DB::transaction(function () use ($account): void {
            $this->app()->remove($account);
            if ($this->uses('accounts')) {
                DB::table('base_account_links')->where('account_id', $account)->delete();
            }
            if ($this->uses('audit')) {
                DB::table('base_audit')->where('subject_type', 'account')->where('subject_id', $account)->update(['details' => null]);
            }
            Audit::note('privacy.remove', 'account', $account);
        });
    }

    private function app(): PersonalData
    {
        $class = config('base.privacy.data');
        $data = is_string($class) ? app($class) : null;

        return $data instanceof PersonalData ? $data : throw new LogicException('Set privacy.data in config/base.php to a class that implements PersonalData.');
    }

    private function uses(string $plugin): bool
    {
        return in_array($plugin, (array) config('base.plugins'), true);
    }
}
