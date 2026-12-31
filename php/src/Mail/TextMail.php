<?php

declare(strict_types=1);

namespace Trawis\Base\Mail;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Plain-text messages, sent at once: ordinary hosting has no queue. */
class TextMail
{
    public function enabled(): bool
    {
        return config('mail.default') === 'smtp';
    }

    /** Checks the settings without contacting the server. */
    public function settingsProblem(): ?MailFailure
    {
        if (! $this->enabled()) {
            return MailFailure::Off;
        }
        $smtp = (array) config('mail.mailers.smtp');
        $complete = is_string($smtp['host'] ?? null) && preg_match('/^[A-Za-z0-9.-]+$/D', $smtp['host'])
            && (int) ($smtp['port'] ?? 0) > 0 && (int) $smtp['port'] <= 65535
            && ($smtp['username'] ?? '') !== '' && ($smtp['password'] ?? '') !== ''
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL);

        return $complete ? null : MailFailure::Settings;
    }

    /** @return MailFailure|null null when the mail server accepted the message */
    public function send(string $to, string $subject, string $body): ?MailFailure
    {
        if ($problem = $this->settingsProblem()) {
            return $problem;
        }
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return MailFailure::Recipient;
        }
        try {
            Mail::mailer('smtp')->raw($body, static function (Message $message) use ($to, $subject): void {
                $message->to($to)->from((string) config('mail.from.address'), self::line((string) config('app.name')))->subject(self::line($subject));
            });

            return null;
        } catch (Throwable $error) {
            $failure = MailFailure::fromError($error);
            Log::warning('A message was not sent.', ['reason' => $failure->value]);

            return $failure;
        }
    }

    /** One line of a header. */
    private static function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public function sendTest(string $to): ?MailFailure
    {
        $app = ['app' => (string) config('app.name')];

        return $this->send($to, (string) __('base::mail.test.subject', $app), (string) __('base::mail.test.body', $app));
    }
}
