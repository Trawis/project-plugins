<?php

declare(strict_types=1);

namespace Trawis\Base\Backup;

use PDO;
use Pdo\Mysql;
use RuntimeException;

/** Writes a MySQL or MariaDB database as SQL that phpMyAdmin and other tools can import. Needs no mysqldump, which most hosting doesn't offer. */
final class DatabaseDump
{
    /** One statement must fit into what the server accepts at once. */
    private const BYTES = 262144;

    public function __construct(private readonly PDO $database) {}

    /** @param  resource  $file */
    public function write(mixed $file): void
    {
        $this->database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        foreach (['SET NAMES utf8mb4', "SET SESSION time_zone = '+00:00'", "SET SESSION sql_mode = ''", 'SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ', 'START TRANSACTION WITH CONSISTENT SNAPSHOT'] as $statement) {
            $this->database->exec($statement);
        }
        $tables = [];
        foreach ($this->all('SHOW FULL TABLES') as $row) {
            [$name, $type] = array_values($row);
            // Better no backup than one that silently misses a part.
            $type === 'BASE TABLE' ? $tables[] = (string) $name : throw new RuntimeException('The backup supports only tables.');
        }
        if ($this->all('SHOW TRIGGERS') !== []) {
            throw new RuntimeException('The backup does not support triggers.');
        }
        $this->put($file, "-- Backup. Importing it replaces the tables of the same name.\nSET NAMES utf8mb4;\nSET time_zone = '+00:00';\nSET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS = 0;\n");
        foreach ($tables as $table) {
            $this->table($file, $table);
        }
        $this->put($file, "\nSET FOREIGN_KEY_CHECKS = 1;\n-- The backup is complete: ".count($tables)." tables.\n");
        $this->database->exec('COMMIT');
    }

    /** @param  resource  $file */
    private function table(mixed $file, string $table): void
    {
        $name = self::name($table);
        $create = (string) array_values($this->all('SHOW CREATE TABLE '.$name)[0])[1];
        $this->put($file, "\nDROP TABLE IF EXISTS {$name};\n{$create};\n");
        $columns = [];
        foreach ($this->all('SHOW COLUMNS FROM '.$name) as $column) {
            // The database fills these in itself.
            if (! preg_match('/\b(?:VIRTUAL|STORED|PERSISTENT)\b/i', (string) $column['Extra'])) {
                $columns[self::name((string) $column['Field'])] = match (true) {
                    (bool) preg_match('/^(?:var)?binary|blob|geometry|point|polygon|linestring/i', (string) $column['Type']) => 'binary',
                    (bool) preg_match('/^bit/i', (string) $column['Type']) => 'bits',
                    default => 'text',
                };
            }
        }
        if ($columns === []) {
            return;
        }
        $kinds = array_values($columns);
        $wanted = implode(', ', array_map(static fn (string $column, string $kind): string => $kind === 'bits' ? "CAST({$column} AS UNSIGNED)" : $column, array_keys($columns), $kinds));
        $start = "INSERT INTO {$name} (".implode(', ', array_keys($columns)).") VALUES\n";
        // Row by row, so that a large table doesn't have to fit into memory.
        $this->buffered(false);
        $rows = $this->query("SELECT {$wanted} FROM {$name}");
        $statement = '';
        while (is_array($row = $rows->fetch(PDO::FETCH_NUM))) {
            $values = [];
            foreach ($row as $i => $value) {
                $values[] = match (true) {
                    $value === null => 'NULL',
                    $kinds[$i] === 'binary' => $value === '' ? "''" : '0x'.bin2hex((string) $value),
                    $kinds[$i] === 'bits' => (string) (int) $value,
                    default => $this->database->quote((string) $value),
                };
            }
            $line = '('.implode(', ', $values).')';
            if ($statement !== '' && strlen($statement) + strlen($line) > self::BYTES) {
                $this->put($file, $statement.";\n");
                $statement = '';
            }
            $statement .= ($statement === '' ? $start : ",\n").$line;
        }
        $rows->closeCursor();
        $this->buffered(true);
        if ($statement !== '') {
            $this->put($file, $statement.";\n");
        }
    }

    private static function name(string $name): string
    {
        return '`'.str_replace('`', '``', $name).'`';
    }

    /** @return list<array<string, mixed>> */
    private function all(string $statement): array
    {
        return array_values($this->query($statement)->fetchAll(PDO::FETCH_ASSOC));
    }

    private function query(string $statement): \PDOStatement
    {
        return $this->database->query($statement) ?: throw new RuntimeException('The database can not be read.');
    }

    private function buffered(bool $on): void
    {
        $this->database->setAttribute(class_exists(Mysql::class) ? Mysql::ATTR_USE_BUFFERED_QUERY : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $on);
    }

    /** @param  resource  $file */
    private function put(mixed $file, string $text): void
    {
        // A full disk must not leave half a backup that looks whole.
        if (fwrite($file, $text) !== strlen($text)) {
            throw new RuntimeException('The backup file can not be written.');
        }
    }
}
