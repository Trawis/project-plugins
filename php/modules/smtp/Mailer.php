<?php
declare(strict_types=1);
namespace PhpSeed\Smtp;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
require_once __DIR__.'/Configuration.php';
final class Mailer
{
    public static function create(array $env,string $appName): PHPMailer {
        if(($env['SMTP_ENABLED']??'')!=='true')throw new RuntimeException('SMTP disabled.');
        Configuration::environment(['smtp_enabled'=>'1','smtp_host'=>$env['SMTP_HOST']??null,'smtp_port'=>$env['SMTP_PORT']??null,'smtp_encryption'=>$env['SMTP_ENCRYPTION']??null,'smtp_username'=>$env['SMTP_USERNAME']??null,'smtp_password'=>$env['SMTP_PASSWORD']??null,'mail_from'=>$env['MAIL_FROM']??null]);
        $mail=new PHPMailer(true);
        $mail->isSMTP();$mail->Host=$env['SMTP_HOST'];$mail->Port=(int)$env['SMTP_PORT'];
        $mail->SMTPAuth=true;$mail->Username=$env['SMTP_USERNAME'];$mail->Password=$env['SMTP_PASSWORD'];
        $mail->SMTPSecure=$env['SMTP_ENCRYPTION']==='ssl'?PHPMailer::ENCRYPTION_SMTPS:PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout=10;$mail->SMTPDebug=0;$mail->CharSet=PHPMailer::CHARSET_UTF8;
        $mail->setFrom($env['MAIL_FROM'],$appName);
        return $mail;
    }
}
