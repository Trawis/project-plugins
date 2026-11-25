<?php
declare(strict_types=1);

/** Local setup validation only. Never sends a message or exposes credentials. */
namespace PhpSeed\Smtp;

use RuntimeException;

final class Configuration
{
    public static function environment(array $input): array
    {
        $enabled=($input['smtp_enabled']??'')==='1';
        if(!$enabled){
            return ['SMTP_ENABLED'=>'false'];
        }
        $env=['SMTP_ENABLED'=>'true'];
        foreach(['smtp_host'=>'SMTP_HOST','smtp_port'=>'SMTP_PORT','smtp_encryption'=>'SMTP_ENCRYPTION','smtp_username'=>'SMTP_USERNAME','smtp_password'=>'SMTP_PASSWORD','mail_from'=>'MAIL_FROM'] as $field=>$key){
            $value=$input[$field]??null;
            if(!is_string($value)||trim($value)===''||strlen($value)>512||preg_match('/[\x00-\x1f\x7f]/',$value))throw new RuntimeException('Invalid SMTP configuration.');
            $env[$key]=$value;
        }
        if(!preg_match('/^[A-Za-z0-9.-]+$/D',$env['SMTP_HOST'])||!ctype_digit($env['SMTP_PORT'])||(int)$env['SMTP_PORT']<1||(int)$env['SMTP_PORT']>65535||!in_array($env['SMTP_ENCRYPTION'],['tls','ssl'],true)||!filter_var($env['MAIL_FROM'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid SMTP configuration.');
        return $env;
    }
}
