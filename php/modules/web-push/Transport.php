<?php
declare(strict_types=1);
namespace PhpSeed\WebPush;
use InvalidArgumentException;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
final class Transport
{
    public static function keys(): array { return VAPID::createVapidKeys(); }
    public static function send(array $vapid,array $subscription,string $title,string $body,array $allowedHosts): array {
        $endpoint=$subscription['endpoint']??'';
        $url=is_string($endpoint)?parse_url($endpoint):false;
        if(!$url||!filter_var($endpoint,FILTER_VALIDATE_URL)||($url['scheme']??'')!=='https'||isset($url['user'])||isset($url['pass'])||isset($url['fragment'])||(isset($url['port'])&&$url['port']!==443)||!in_array(strtolower($url['host']??''),$allowedHosts,true))throw new InvalidArgumentException('Untrusted push endpoint.');
        $client=new WebPush(['VAPID'=>$vapid],[],10,['allow_redirects'=>false]);
        $report=$client->sendOneNotification(Subscription::create($subscription),json_encode(['title'=>$title,'body'=>$body],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),['TTL'=>300,'urgency'=>'normal']);
        return ['sent'=>$report->isSuccess(),'expired'=>$report->isSubscriptionExpired()];
    }
}
