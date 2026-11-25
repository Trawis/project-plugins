<?php

declare(strict_types=1);

use PhpSeed\Smtp\Mailer;
use PhpSeed\Smtp\Configuration;
use PhpSeed\WebPush\Transport;
use PHPMailer\PHPMailer\PHPMailer;

$root = $argv[1] ?? throw new InvalidArgumentException('Expected assembled consumer root.');
require $root . '/vendor/autoload.php';
require $root . '/modules/smtp/Mailer.php';
require $root . '/modules/web-push/Transport.php';

function check(bool $condition): void
{
    if (!$condition) {
        throw new RuntimeException('Dependency integration check failed.');
    }
}

$input = [
    'smtp_enabled' => '1',
    'smtp_host' => 'smtp.example.test',
    'smtp_port' => '587',
    'smtp_encryption' => 'tls',
    'smtp_username' => 'test@example.test',
    'smtp_password' => 'synthetic-password',
    'mail_from' => 'test@example.test',
];
$env = Configuration::environment($input);
$mailer = Mailer::create($env, 'Test');
check($mailer instanceof PHPMailer);
check($mailer->Mailer === 'smtp' && $mailer->Host === 'smtp.example.test' && $mailer->Port === 587);
check($mailer->SMTPSecure === PHPMailer::ENCRYPTION_STARTTLS && $mailer->SMTPAuth);
check($mailer->From === 'test@example.test' && $mailer->SMTPDebug === 0);
$mailer->addAddress('recipient@example.test');
$mailer->Subject = 'Dependency smoke test';
$mailer->Body = 'Synthetic test message';
check($mailer->preSend());
check(str_contains($mailer->getSentMIMEMessage(), 'Synthetic test message'));
$keys = Transport::keys();
check(isset($keys['publicKey'], $keys['privateKey']));
check(is_string($keys['publicKey']) && strlen($keys['publicKey']) > 40);
check(is_string($keys['privateKey']) && strlen($keys['privateKey']) > 30);
// Never call send() or emit generated private keys.
echo "Composer dependency integration checks passed (no network delivery).\n";
