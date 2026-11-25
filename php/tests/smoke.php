<?php
declare(strict_types=1);
require __DIR__.'/../installer/Modules.php';
require __DIR__.'/../modules/pwa/Manifest.php';
require __DIR__.'/../modules/web-push/Transport.php';
use PhpSeed\Installer\Modules;
use PhpSeed\Pwa\Manifest;
use PhpSeed\WebPush\Transport;
function check(bool $ok): void {if(!$ok)throw new RuntimeException('Smoke failed.');}
check(Modules::environment([],[])===['SMTP_ENABLED'=>'false','PWA_ENABLED'=>'false','PUSH_ENABLED'=>'false']);
try{Modules::environment(['smtp_enabled'=>'1'],[]);throw new RuntimeException('Expected rejection.');}catch(InvalidArgumentException){}
try{Modules::environment(['push_enabled'=>'1'],['pwa','web-push']);throw new RuntimeException('Expected rejection.');}catch(InvalidArgumentException){}
check(Modules::environment(['pwa_enabled'=>'1','push_enabled'=>'1'],['pwa','web-push'])['PUSH_ENABLED']==='true');
$smtp=['smtp_enabled'=>'1','smtp_host'=>'mail.example.test','smtp_port'=>'587','smtp_encryption'=>'tls','smtp_username'=>'test','smtp_password'=>'example','mail_from'=>'test@example.test'];
check(Modules::environment($smtp,['smtp'])['SMTP_PORT']==='587');
// Both current consumers use this same local SMTP validation contract.
foreach ([
    'smtp_host' => 'bad host',
    'smtp_port' => '65536',
    'smtp_encryption' => 'none',
    'smtp_username' => '',
    'smtp_password' => "bad\nvalue",
    'mail_from' => 'invalid',
] as $field => $value) {
    $rejected = false;
    try {
        Modules::environment(array_replace($smtp, [$field => $value]), ['smtp']);
    } catch (RuntimeException) {
        $rejected = true;
    }
    check($rejected);
}
check(Modules::environment($smtp, ['smtp'])['SMTP_PASSWORD'] === $smtp['smtp_password']);
check(Modules::environment(array_replace($smtp, ['smtp_enabled' => '0']), ['smtp']) === [
    'SMTP_ENABLED' => 'false', 'PWA_ENABLED' => 'false', 'PUSH_ENABLED' => 'false',
]);
check(json_decode(Manifest::json('Test','Test','/icon192.png','/icon512.png'),true)['display']==='standalone');
try{Manifest::json('Test','Test','https://example.test/icon.png','/icon512.png');throw new RuntimeException('Expected rejection.');}catch(InvalidArgumentException){}
try{Transport::send([],['endpoint'=>'https://untrusted.example.test/push'],'Test','Test',['push.example.test']);throw new RuntimeException('Expected rejection.');}catch(InvalidArgumentException){}
echo "Smoke checks passed.\n";
