<?php

declare(strict_types=1);

namespace Trawis\Base\Mail;

use Throwable;

/** Why a message was not sent, without the server's own words: those can contain addresses and user names. */
enum MailFailure: string
{
    case Off = 'off';
    case Settings = 'settings';
    case Connection = 'connection';
    case Encryption = 'encryption';
    case SignIn = 'sign_in';
    case Sender = 'sender';
    case Recipient = 'recipient';
    case Unknown = 'unknown';

    public static function fromError(Throwable $error): self
    {
        $text = strtolower($error->getMessage());
        $has = static fn (string ...$parts): bool => array_filter($parts, static fn (string $part): bool => str_contains($text, $part)) !== [];

        // The order matters: Symfony reports failed encryption as a connection error too.
        return match (true) {
            $has('authenticat', '535', '534') => self::SignIn,
            $has('starttls', 'tls required', 'certificate', 'ssl operation', 'crypto') => self::Encryption,
            $has('connect', 'timed out', 'timeout', 'getaddrinfo') => self::Connection,
            $has('mail from', 'sender') => self::Sender,
            $has('rcpt', 'recipient', 'addr-spec') => self::Recipient,
            default => self::Unknown,
        };
    }

    public function text(): string
    {
        return (string) __('base::mail.failure.'.$this->value);
    }
}
