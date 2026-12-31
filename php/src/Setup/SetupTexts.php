<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

/** The installer's texts. Laravel's translations aren't available before the app starts. */
final class SetupTexts
{
    /** @var array<string, string> */
    private readonly array $texts;

    public function __construct(public readonly string $language)
    {
        $file = __DIR__.'/texts/'.(preg_match('/^[a-z]{2}$/D', $language) ? $language : 'hr').'.php';
        $this->texts = require is_file($file) ? $file : __DIR__.'/texts/hr.php';
    }

    /** @param  array<string, string>  $values */
    public function get(string $key, array $values = []): string
    {
        $text = $this->texts[$key] ?? $this->texts['failed'];
        foreach ($values as $name => $value) {
            $text = str_replace(':'.$name, $value, $text);
        }

        return $text;
    }

    public function has(string $key): bool
    {
        return isset($this->texts[$key]);
    }
}
