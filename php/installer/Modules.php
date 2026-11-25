<?php
declare(strict_types=1);
namespace PhpSeed\Installer;
use InvalidArgumentException;
final class Modules
{
    public static function environment(array $input,array $available): array {
        $env=[];
        foreach(['smtp'=>'smtp_enabled','pwa'=>'pwa_enabled','web-push'=>'push_enabled'] as $id=>$field){
            $on=($input[$field]??'')==='1';
            if($on&&!in_array($id,$available,true))throw new InvalidArgumentException('Module unavailable.');
            $env[match($id){'smtp'=>'SMTP_ENABLED','pwa'=>'PWA_ENABLED','web-push'=>'PUSH_ENABLED'}]=$on?'true':'false';
        }
        if($env['PUSH_ENABLED']==='true'&&$env['PWA_ENABLED']!=='true')throw new InvalidArgumentException('Web Push requires PWA.');
        if($env['SMTP_ENABLED']==='true'){
            require_once __DIR__.'/../modules/smtp/Configuration.php';
            $env+=\PhpSeed\Smtp\Configuration::environment($input);
        }
        return $env;
    }
}
