<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;
use Trawis\Base\Mail\MailFailure;
use Trawis\Base\Mail\MailSettings;
use Trawis\Base\Mail\TextMail;
use Trawis\Base\Tests\TestCase;

final class MailTest extends TestCase
{
    protected array $base = ['plugins' => ['mail']];

    /** @var list<array{to: string, subject: string, body: string}> */
    public static array $sent = [];

    public static ?string $error = null;

    protected function setUp(): void
    {
        parent::setUp();
        self::$sent = [];
        self::$error = null;
        config(['app.name' => 'Primjer', 'mail' => MailSettings::config(static fn (string $key, mixed $default = null): mixed => [
            'SMTP_ENABLED' => true, 'SMTP_HOST' => 'smtp.example.test', 'SMTP_USERNAME' => 'user', 'SMTP_PASSWORD' => 'tajna', 'MAIL_FROM' => 'app@example.test', 'APP_NAME' => 'Primjer',
        ][$key] ?? $default, 'App')]);
        Mail::extend('test', static fn (): AbstractTransport => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                if (MailTest::$error !== null) {
                    throw new RuntimeException(MailTest::$error);
                }
                $mail = MessageConverter::toEmail($message->getOriginalMessage()::class === Email::class ? $message->getOriginalMessage() : throw new RuntimeException('Unexpected message.'));
                MailTest::$sent[] = ['to' => $mail->getTo()[0]->getAddress(), 'subject' => (string) $mail->getSubject(), 'body' => (string) $mail->getTextBody()];
            }

            public function __toString(): string
            {
                return 'test';
            }
        });
        config(['mail.mailers.smtp.transport' => 'test']);
    }

    public function test_encryption_is_always_required_and_nothing_is_sent_while_mail_is_off(): void
    {
        $off = MailSettings::config(static fn (string $key, mixed $default = null): mixed => $default, 'App');
        self::assertSame('array', $off['default']);
        self::assertTrue($off['mailers']['smtp']['require_tls']);
        self::assertSame('smtp', $off['mailers']['smtp']['scheme']);
        self::assertSame('smtps', MailSettings::config(static fn (string $key, mixed $default = null): mixed => $key === 'SMTP_ENCRYPTION' ? 'ssl' : $default, 'App')['mailers']['smtp']['scheme']);
        config(['mail.default' => 'array']);
        self::assertSame(MailFailure::Off, (new TextMail)->sendTest('ana@example.test'));
    }

    public function test_a_test_message_is_sent_in_the_language_of_the_app(): void
    {
        $this->app->setLocale('hr');
        self::assertNull((new TextMail)->sendTest('ana@example.test'));
        self::assertSame(['to' => 'ana@example.test', 'subject' => 'Primjer – Probna poruka'], array_slice(self::$sent[0], 0, 2));
    }

    public function test_a_line_break_in_the_subject_cannot_add_a_header(): void
    {
        self::assertNull((new TextMail)->send('ana@example.test', "Naslov\r\nBcc: x@example.test", 'Tekst'));
        self::assertSame('Naslov Bcc: x@example.test', self::$sent[0]['subject']);
    }

    /** @return iterable<array{string, MailFailure}> */
    public static function errors(): iterable
    {
        yield ['Failed to authenticate on SMTP server with username "user" using: LOGIN 535 5.7.8', MailFailure::SignIn];
        yield ['Connection could not be established with host "smtp.example.test:587": stream_socket_client(): SSL operation failed', MailFailure::Encryption];
        yield ['Connection could not be established with host "smtp.example.test:587"', MailFailure::Connection];
        yield ['Expected response code "250" but got code "550", with message "550 rcpt to: unknown"', MailFailure::Recipient];
        yield ['Expected response code "250" but got "553 Sender address rejected"', MailFailure::Sender];
        yield ['Something else', MailFailure::Unknown];
    }

    #[DataProvider('errors')]
    public function test_a_failure_is_explained_without_details(string $error, MailFailure $expected): void
    {
        self::$error = $error;
        self::assertSame($expected, (new TextMail)->send('ana@example.test', 'Naslov', 'Tekst'));
        foreach (['hr', 'en'] as $language) {
            $this->app->setLocale($language);
            self::assertStringNotContainsString('base::', $expected->text());
            self::assertStringNotContainsString('user"', $expected->text());
        }
    }

    public function test_incomplete_settings_and_wrong_addresses_never_reach_the_server(): void
    {
        self::assertSame(MailFailure::Recipient, (new TextMail)->send('ana', 'Naslov', 'Tekst'));
        config(['mail.mailers.smtp.password' => '']);
        self::assertSame(MailFailure::Settings, (new TextMail)->send('ana@example.test', 'Naslov', 'Tekst'));
        self::assertSame([], self::$sent);
    }
}
