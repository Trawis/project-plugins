<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit\Settings;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trawis\Base\Settings\EnvFile;
use UnexpectedValueException;

final class EnvFileTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'env');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    /** @return iterable<string, array{string}> */
    public static function passwords(): iterable
    {
        foreach (['null', 'true', 'false', 'empty', '(null)', "'quoted'", '"double"', 'Pa$$w0rd', 'a\\b', '#hash', ' spaces '] as $password) {
            yield $password => [$password];
        }
    }

    #[DataProvider('passwords')]
    public function test_a_password_is_read_exactly_as_it_was_written(string $password): void
    {
        $this->write(['DB_PASSWORD' => $password]);
        self::assertSame($password, $this->reader()('DB_PASSWORD'));
    }

    public function test_switches_and_numbers_are_typed_and_missing_values_use_the_default(): void
    {
        $this->write(['SMTP_ENABLED' => 'yes', 'ALERTS_ENABLED' => 'off', 'SMTP_PORT' => '465']);
        $read = $this->reader();
        self::assertTrue($read('SMTP_ENABLED'));
        self::assertFalse($read('ALERTS_ENABLED'));
        self::assertSame(465, $read('SMTP_PORT'));
        self::assertSame('default', $read('NOT_WRITTEN', 'default'));
    }

    public function test_an_invalid_switch_or_number_stops_the_app_without_showing_the_value(): void
    {
        $this->write(['PUSH_ENABLED' => 'maybe', 'SESSION_LIFETIME' => 'long']);
        foreach (['PUSH_ENABLED', 'SESSION_LIFETIME'] as $key) {
            try {
                $this->reader()($key);
                self::fail('An invalid value was accepted.');
            } catch (UnexpectedValueException $error) {
                self::assertStringContainsString($key, $error->getMessage());
                self::assertStringNotContainsString('maybe', $error->getMessage());
            }
        }
    }

    public function test_development_and_missing_files_use_the_fallback(): void
    {
        file_put_contents($this->file, "APP_ENV=local\nDB_DATABASE=dev\nDB_PASSWORD=null\n");
        self::assertSame('fallback', $this->reader()('DB_PASSWORD'));
        unlink($this->file);
        self::assertSame('fallback', $this->reader()('DB_PASSWORD'));
    }

    private function reader(): callable
    {
        return EnvFile::reader($this->file, static fn (): string => 'fallback');
    }

    /** @param  array<string, string>  $values */
    private function write(array $values): void
    {
        $lines = ['APP_ENV="production"', 'DB_DATABASE="app"'];
        foreach ($values as $key => $value) {
            $lines[] = $key.'="'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
        }
        file_put_contents($this->file, implode("\n", $lines)."\n");
    }
}
