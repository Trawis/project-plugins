<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Support\Facades\File;
use Trawis\Base\Tests\TestCase;
use Trawis\Base\Ui\Assets;
use Trawis\Base\Ui\Modules;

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

    public function test_modules_are_kept_until_one_of_them_changes(): void
    {
        $folder = public_path('js');
        File::ensureDirectoryExists($folder);
        try {
            file_put_contents($folder.'/app.js', "import './other.js';");
            file_put_contents($folder.'/other.js', '1;');
            $first = Modules::url('app.js');
            self::assertMatchesRegularExpression('#^/js/[0-9a-f]{16}/app\.js$#', $first);
            self::assertSame([$first, Modules::url('other.js'), Modules::url('base/locale.js'), Modules::url('base/ui.js')], Modules::all());
            foreach (Modules::all() as $url) {
                self::assertStringContainsString('immutable', (string) $this->get($url)->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=utf-8')->headers->get('Cache-Control'));
            }
            self::assertSame("import './other.js';", $this->get($first)->getContent());
            file_put_contents($folder.'/other.js', '2;');
            self::assertNotSame($first, Modules::url('app.js'), 'a change of one module changes the address of all');
            self::assertStringNotContainsString('immutable', (string) $this->get($first)->assertOk()->headers->get('Cache-Control'));
            foreach (['missing.js', 'base/theme.js', 'base/missing.js', '..%2Findex.php', 'app.js.map'] as $name) {
                $this->get(Modules::url($name))->assertNotFound();
            }
        } finally {
            File::deleteDirectory($folder);
        }
    }
}
