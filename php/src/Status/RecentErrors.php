<?php

declare(strict_types=1);

namespace Trawis\Base\Status;

use Illuminate\Support\Carbon;

/** The newest entries of the application log, without the values that people entered. */
class RecentErrors
{
    /** Enough for the last few hundred errors, and quick to read on any hosting. */
    private const BYTES = 262144;

    /** @return list<array{at: Carbon, message: string, place: string, count: int}> the newest first, equal ones together */
    public function latest(int $limit = 20): array
    {
        $found = [];
        foreach ($this->lines() as $line) {
            if (! preg_match('/^\[([0-9T :.+-]{19,32})\] \w+\.(?:ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/', $line, $match)) {
                continue;
            }
            [$message, $place] = $this->explain($match[2]);
            $key = $message.'|'.$place;
            $found[$key] ??= ['at' => Carbon::parse($match[1], (string) config('app.timezone')), 'message' => $message, 'place' => $place, 'count' => 0];
            $found[$key]['count']++;
        }

        return array_slice(array_values($found), 0, $limit);
    }

    /** @return array{string, string} */
    private function explain(string $entry): array
    {
        $place = '';
        if (preg_match('/\[object\] \(([\w\\\\]+)\(code: [^)]*\): .* at ([^\s]+?):(\d+)\)/', $entry, $match)) {
            $place = class_basename(str_replace('\\\\', '\\', $match[1])).', '.basename($match[2]).':'.$match[3];
        }
        $message = explode(' {"', $entry, 2)[0];

        return [self::withoutValues($message), $place];
    }

    /** Values in quotes, addresses, links, long codes and paths can identify somebody or give a secret away. */
    public static function withoutValues(string $text): string
    {
        $text = (string) preg_replace([
            '/[^\s@<>"\']+@[^\s@<>"\']+/u',
            '~\bhttps?://[^\s"\')]+~i',
            '/\b\d{1,3}(?:\.\d{1,3}){3}\b|(?<![\w:])(?:[0-9a-f]{0,4}:){3,7}[0-9a-f]{0,4}(?![\w:])/i',
            '~(?<![\w.])/(?:[\w.-]+/)+([\w.-]+)~',
            '/"[^"]*"|\'[^\']*\'|„[^“”]*[“”]/u',
            '/\b(?=\w*\d)[A-Za-z0-9_+\/=-]{16,}|\b\d{6,}\b/',
        ], ['[…]', '[…]', '[…]', '$1', '[…]', '[…]'], $text);

        return mb_strimwidth(trim($text), 0, 240, '…');
    }

    /** @return list<string> the newest first */
    private function lines(): array
    {
        $files = glob(storage_path('logs/*.log')) ?: [];
        usort($files, static fn (string $a, string $b): int => (int) @filemtime($b) <=> (int) @filemtime($a));
        $lines = [];
        $left = self::BYTES;
        foreach ($files as $file) {
            $size = (int) @filesize($file);
            $text = (string) @file_get_contents($file, false, null, max(0, $size - $left));
            array_push($lines, ...array_reverse(explode("\n", $text)));
            $left -= strlen($text);
            if ($left <= 0) {
                break;
            }
        }

        return $lines;
    }
}
