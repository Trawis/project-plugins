<?php

declare(strict_types=1);

namespace Trawis\Base\Privacy;

/**
 * The app's public privacy notice. Details that only the operator knows come from privacy.details in config/base.php;
 * while a needed one is missing, the notice is a draft and says what is missing.
 */
abstract class Notice
{
    /**
     * The details that are needed with the features switched on now.
     *
     * @return array<string, array{setting: string, label: string, email?: bool}> name => setting in .env, and the words shown while it is missing
     */
    abstract protected function details(): array;

    /**
     * @param  array<string, string>  $details  name => value, or [label] while it is missing
     * @return list<array{title: string, paragraphs: list<string>}>
     */
    abstract protected function sections(array $details): array;

    /** @return list<string> settings that still have to be filled in */
    public function missing(): array
    {
        $missing = [];
        foreach ($this->details() as $name => $detail) {
            if ($this->value($name, $detail['email'] ?? false) === null) {
                $missing[] = $detail['setting'];
            }
        }

        return $missing;
    }

    /** @return array{draft: bool, sections: list<array{title: string, paragraphs: list<string>}>} */
    public function page(): array
    {
        $values = [];
        foreach ($this->details() as $name => $detail) {
            $values[$name] = $this->value($name, $detail['email'] ?? false) ?? '['.$detail['label'].']';
        }

        return ['draft' => $this->missing() !== [], 'sections' => $this->sections($values)];
    }

    /** Square brackets are what an example value looks like. */
    private function value(string $name, bool $email): ?string
    {
        $value = trim((string) config('base.privacy.details.'.$name));

        return $value === '' || strpbrk($value, '[]') !== false || ($email && ! filter_var($value, FILTER_VALIDATE_EMAIL)) ? null : $value;
    }
}
