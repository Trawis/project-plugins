<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Trawis\Base\Locale\TextCheck;

final class TextCheckTest extends TestCase
{
    public function test_the_texts_of_the_base_are_complete_in_every_language(): void
    {
        self::assertSame([], TextCheck::problems(dirname(__DIR__, 2).'/lang'));
    }

    public function test_every_kind_of_mistake_is_found(): void
    {
        $folder = sys_get_temp_dir().'/texts-'.bin2hex(random_bytes(6));
        $texts = [
            'hr' => ['same' => 'Isto', 'only' => 'Samo hrvatski', 'name' => 'Bok, :name', 'teams' => ':count tim|:count timova', 'empty' => ' ', 'nested' => ['range' => '{0} nema|:count tima|:count timova']],
            'en' => ['same' => 'Same', 'name' => 'Hi, :person', 'teams' => ':count team|:count teams', 'empty' => 'x', 'nested' => ['range' => ':count|:count']],
        ];
        foreach ($texts as $language => $lines) {
            mkdir($folder.'/'.$language, 0700, true);
            file_put_contents($folder.'/'.$language.'/ui.php', '<?php return '.var_export($lines, true).';');
        }
        $problems = TextCheck::problems($folder);
        foreach ($texts as $language => $lines) {
            unlink($folder.'/'.$language.'/ui.php');
            rmdir($folder.'/'.$language);
        }
        rmdir($folder);
        sort($problems);
        self::assertSame([
            'en: missing ui.only',
            'hr: empty ui.empty',
            'hr: ui.nested.range uses a range instead of plural forms',
            'hr: ui.teams has 2 plural forms instead of 3',
            'ui.name: en and hr use different placeholders',
        ], $problems);
    }
}
