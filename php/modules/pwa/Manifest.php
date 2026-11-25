<?php
declare(strict_types=1);
namespace PhpSeed\Pwa;
use InvalidArgumentException;
final class Manifest
{
    public static function json(string $name,string $shortName,string $icon192,string $icon512): string {
        foreach([$icon192,$icon512] as $path)if(!preg_match('~^/[A-Za-z0-9_/-]+\.png$~D',$path)||str_contains($path,'//'))throw new InvalidArgumentException('Local PNG icon required.');
        return json_encode(['id'=>'/','name'=>$name,'short_name'=>$shortName,'start_url'=>'/','scope'=>'/','display'=>'standalone','background_color'=>'#ffffff','theme_color'=>'#ffffff','icons'=>[['src'=>$icon192,'sizes'=>'192x192','type'=>'image/png'],['src'=>$icon512,'sizes'=>'512x512','type'=>'image/png']]],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    }
}
