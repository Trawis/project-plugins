<?php

declare(strict_types=1);

namespace Trawis\Base\Backup;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use Trawis\Base\Accounts\Accounts;
use Trawis\Base\Accounts\PasswordRefused;
use Trawis\Base\Accounts\Passwords;
use Trawis\Base\Audit\Audit;

/** Sends the backup to the browser. The file holds everything, so an open browser alone is not enough: the password is asked again. */
final class BackupController
{
    public function __invoke(Request $request, Accounts $accounts, Backup $backup): BinaryFileResponse|RedirectResponse
    {
        $account = $accounts->current();
        $password = $request->input('password');
        if ($account === null || ! is_string($password) || ! Passwords::matches($password, $account->getAuthPassword())) {
            return $this->refuse(PasswordRefused::current()->text());
        }
        if (! Backup::possible()) {
            return $this->refuse((string) __('base::backup.no_zip'));
        }
        try {
            $file = $backup->create();
        } catch (Throwable $error) {
            report($error);

            return $this->refuse((string) __('base::backup.failed'));
        }
        Audit::note(Backup::ACTION, 'account', $account->getAuthIdentifier());

        return response()->download($file, Backup::name(), ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store, private'])->deleteFileAfterSend();
    }

    private function refuse(string $problem): RedirectResponse
    {
        return redirect()->route('base.status')->with('problem', $problem);
    }
}
