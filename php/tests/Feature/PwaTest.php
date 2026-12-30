<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Trawis\Base\Tests\TestCase;

final class PwaTest extends TestCase
{
    protected array $base = ['plugins' => ['pwa'], 'pwa' => ['enabled' => true, 'theme_color' => '#126d65', 'icons' => ['192' => __FILE__], 'push' => ['enabled' => true, 'renew_url' => '/api/push/subscribe', 'vapid' => ['publicKey' => 'public', 'privateKey' => 'never-shown']]]];

    public function test_the_manifest_describes_the_app(): void
    {
        config(['app.name' => 'Naša aplikacija </script>']);
        $this->get('/manifest.webmanifest')->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('name', 'Naša aplikacija </script>')
            ->assertJsonPath('theme_color', '#126d65')
            ->assertJsonPath('icons.1.src', '/pwa-icon-512.png');
    }

    public function test_the_worker_contains_the_push_part_only_when_push_is_on(): void
    {
        config(['app.name' => "Ana's app"]);
        $worker = (string) $this->get('/sw.js')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->getContent();
        self::assertStringContainsString('const PUSH = {"title":"Ana\'s app","icon":"\/pwa-icon-192.png","renew":"\/api\/push\/subscribe","key":"public"};', $worker);
        self::assertStringContainsString('pushsubscriptionchange', $worker);
        self::assertStringNotContainsString('never-shown', $worker);
        config(['base.pwa.push.enabled' => false]);
        self::assertStringNotContainsString('PUSH', (string) $this->get('/sw.js')->getContent());
    }

    public function test_a_missing_icon_and_a_disabled_app_answer_not_found(): void
    {
        $this->get('/pwa-icon-192.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/pwa-icon-512.png')->assertNotFound();
        $this->get('/pwa-icon-64.png')->assertNotFound();
        config(['base.pwa.enabled' => false]);
        foreach (['/manifest.webmanifest', '/sw.js', '/pwa.js', '/pwa-icon-192.png'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
