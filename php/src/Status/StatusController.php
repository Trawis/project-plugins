<?php

declare(strict_types=1);

namespace Trawis\Base\Status;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use Throwable;
use Trawis\Base\Accounts\Accounts;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Backup\Backup;
use Trawis\Base\Mail\TextMail;

final class StatusController
{
    public function __construct(private readonly SystemStatus $status, private readonly RecentErrors $errors) {}

    /** For monitoring services: says only whether the app can work, nothing about why not. */
    public function health(): JsonResponse
    {
        try {
            DB::select('SELECT 1');
        } catch (Throwable $error) {
            report($error);

            return response()->json(['status' => 'error'], 503, ['Cache-Control' => 'no-store']);
        }

        return response()->json(['status' => 'ok'], 200, ['Cache-Control' => 'no-store']);
    }

    public function show(): Response
    {
        $view = View::file(dirname(__DIR__, 2).'/resources/views/status/page.blade.php', [
            'layout' => (string) config('base.status.layout'),
            'warnings' => $this->status->warnings(),
            'versions' => $this->status->versions(),
            'tasks' => $this->status->tasks(),
            'errors' => $this->errors->latest(),
            'mail' => $this->status->uses('mail') ? app(TextMail::class)->settingsProblem()?->text() ?? '' : null,
            'log' => $this->status->uses('audit') ? $this->log() : null,
            'backup' => $this->status->uses('backup') ? ['possible' => Backup::possible(), 'last' => Backup::last()] : null,
        ]);

        return response($view)->withHeaders(['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    /** Sends the test message to the administrator who asked for it, never to another address. */
    public function testMail(Accounts $accounts, TextMail $mail): RedirectResponse
    {
        $address = (string) $accounts->current()?->getAttribute('email');
        $failure = $mail->sendTest($address);

        return redirect()->route('base.status')->with($failure === null ? 'message' : 'problem', $failure === null ? (string) __('base::status.mail.sent', ['address' => $address]) : $failure->text());
    }

    /**
     * Equal entries that follow each other are shown once, so that somebody who tries passwords can't push everything else off the page.
     *
     * @return list<array{at: Carbon, who: string, what: string, about: string, count: int}>
     */
    private function log(): array
    {
        $names = [];
        $name = function (?string $id) use (&$names): string {
            if ($id === null) {
                return (string) __('base::status.log.nobody');
            }

            return $names[$id] ??= (string) ($this->status->uses('accounts') ? app(Accounts::class)->byId($id)?->getAttribute('email') : null) ?: '#'.$id;
        };
        $entries = [];
        foreach ((new Audit)->latest(200) as $entry) {
            $key = 'audit.'.str_replace('.', '_', $entry['action']);
            $shown = [
                'at' => Carbon::parse($entry['happened_at'], 'UTC'),
                'who' => $name($entry['actor_id']).($entry['viewing_as'] === null ? '' : ' → '.$name($entry['viewing_as'])),
                // An app names its own actions in lang/<language>/audit.php.
                'what' => (string) (Lang::has($key) ? __($key) : (Lang::has('base::'.$key) ? __('base::'.$key) : $entry['action'])),
                'about' => (string) ($entry['details']['name'] ?? ($entry['subject_type'] === 'account' && $entry['subject_id'] !== null ? $name($entry['subject_id']) : $entry['subject_id'] ?? '')),
                'count' => 1,
            ];
            $last = array_key_last($entries);
            if ($last !== null && array_diff_key($entries[$last], ['at' => 1, 'count' => 1]) === array_diff_key($shown, ['at' => 1, 'count' => 1])) {
                $entries[$last]['count']++;
            } elseif (count($entries) < 50) {
                $entries[] = $shown;
            } else {
                break;
            }
        }

        return $entries;
    }
}
