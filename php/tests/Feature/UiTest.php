<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Trawis\Base\Tests\TestCase;
use Trawis\Base\Ui\Assets;

final class UiTest extends TestCase
{
    protected array $base = ['plugins' => ['ui', 'http', 'locale'], 'locale' => ['available' => ['hr', 'en']], 'ui' => ['theme_key' => 'app.theme', 'browser_bar' => ['light' => '#ffffff', 'dark' => '#102030']]];

    public function test_files_are_kept_for_a_year_only_under_their_own_version(): void
    {
        foreach (Assets::TYPES as $name => $type) {
            $url = Assets::url($name);
            self::assertMatchesRegularExpression('#^/base/'.preg_quote($name).'\?v=[a-f0-9]{16}$#', $url);
            $response = $this->get($url)->assertOk()->assertHeader('Content-Type', $type);
            self::assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
            foreach (["/base/{$name}", "/base/{$name}?v=0123456789abcdef", "/base/{$name}?v[]=x"] as $other) {
                $response = $this->get($other)->assertOk();
                self::assertSame('no-cache, private', $response->headers->get('Cache-Control'));
            }
            $this->get("/base/{$name}", ['If-None-Match' => (string) $response->headers->get('ETag')])->assertStatus(304);
        }
        $this->get('/base/other.js')->assertNotFound();
    }

    public function test_the_theme_knows_the_app_and_the_language(): void
    {
        self::assertStringStartsWith('const THEME = {"key":"app.theme","bar":{"light":"#ffffff","dark":"#102030"},"texts":{"label":"Tema; trenutno: :name"', (string) $this->get('/base/theme.js', ['Accept-Language' => 'hr'])->getContent());
        $croatian = Assets::url('theme.js');
        self::assertStringContainsString('"dark":"Dark"', (string) $this->get('/base/theme.js', ['Accept-Language' => 'en'])->getContent());
        self::assertNotSame($croatian, Assets::url('theme.js'), 'another language has another address');
    }
}
