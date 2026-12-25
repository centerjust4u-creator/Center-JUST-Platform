<?php

namespace App\Backups;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDO;
use Pdo\Mysql;
use RuntimeException;

/**
 * Writes the whole database to one compressed SQL file, and reads such a file back.
 *
 * Made in PHP because the web hosting does not let PHP start mysqldump. The file has one command on each line, so
 * the usual tools (mysql, phpMyAdmin) can read it too. MySQL and MariaDB only.
 */
class DatabaseCopy
{
    private const END = '-- CENTER JUST: end of the copy.';

    /** Their structure is copied, but not their rows: they hold only signed-in visitors and temporary things. */
    private const EMPTIED = ['sessions', 'cache', 'cache_locks', 'password_reset_tokens'];

    /** One command stays well below what a database accepts at once, also with long essays in it. */
    private const ROWS_IN_ONE_COMMAND = 200;

    private const BYTES_IN_ONE_COMMAND = 1024 * 1024;

    /** @return array{tables: int, rows: int} */
    public static function write(string $path): array
    {
        $file = gzopen($path, 'wb6') ?: throw new RuntimeException("The copy cannot be written to $path.");
        $put = fn (string $line) => gzwrite($file, "$line\n") === strlen($line) + 1 ?: throw new RuntimeException('The copy cannot be written. The disk may be full.');
        $count = ['tables' => 0, 'rows' => 0];
        // Rows are read one by one, so that a large table does not fill the memory.
        $pdo = self::connect(buffered: false)->getPdo();

        try {
            // All tables as they are at this one moment, while students go on working.
            $pdo->exec("SET time_zone = '+00:00'");
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

            $put('-- CENTER JUST, copy of the database, '.now()->utc()->format('Y-m-d H:i').' UTC');
            foreach (self::settings() as $setting) {
                $put("$setting;");
            }
            foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $name = self::name($table);
                $create = $pdo->query("SHOW CREATE TABLE $name")->fetchAll(PDO::FETCH_NUM)[0][1];
                $put("DROP TABLE IF EXISTS $name;");
                $put(preg_replace('/\R\s*/', ' ', $create).';');
                $count['tables']++;
                if (! in_array($table, self::EMPTIED, true)) {
                    $count['rows'] += self::writeRows($pdo, $name, $put);
                }
            }
            $put(self::END);
        } finally {
            $pdo = null;
            DB::purge('backup');
            $closed = gzclose($file);
        }
        if (! $closed) {
            throw new RuntimeException('The copy cannot be written. The disk may be full.');
        }

        return $count;
    }

    private static function writeRows(PDO $pdo, string $name, \Closure $put): int
    {
        $rows = $pdo->query("SELECT * FROM $name", PDO::FETCH_ASSOC);
        $count = 0;
        $waiting = [];
        $bytes = 0;
        $columns = null;
        $flush = function () use (&$waiting, &$bytes, &$columns, $name, $put) {
            if ($waiting !== []) {
                $put("INSERT INTO $name ($columns) VALUES ".implode(',', $waiting).';');
                $waiting = [];
                $bytes = 0;
            }
        };
        foreach ($rows as $row) {
            $columns ??= implode(',', array_map(self::name(...), array_keys($row)));
            // quote() writes a line break as \n, so a row never takes more than one line.
            $values = '('.implode(',', array_map(fn (mixed $value) => match (true) {
                $value === null => 'NULL',
                is_int($value) => (string) $value,
                // All digits, where a plain conversion would round.
                is_float($value) => json_encode($value),
                default => $pdo->quote((string) $value),
            }, $row)).')';
            $waiting[] = $values;
            $bytes += strlen($values);
            $count++;
            if (count($waiting) === self::ROWS_IN_ONE_COMMAND || $bytes > self::BYTES_IN_ONE_COMMAND) {
                $flush();
            }
        }
        $flush();

        return $count;
    }

    /** Whether the file can be read to its end. A copy that was cut off has no last line. */
    public static function isComplete(string $path): bool
    {
        if (! is_file($path) || ! $file = @gzopen($path, 'rb')) {
            return false;
        }
        $last = '';
        while (($line = @gzgets($file)) !== false) {
            // A very long line comes in parts; only the end of the file matters.
            $last = $line;
        }
        gzclose($file);

        return rtrim($last) === self::END;
    }

    /** Replaces everything in the database with the copy. */
    public static function restore(string $path, ?string $database = null): void
    {
        if (! self::isComplete($path)) {
            throw new RuntimeException('This file is not a complete copy, so nothing was changed.');
        }
        $connection = self::connect($database);
        $pdo = $connection->getPdo();
        $file = gzopen($path, 'rb');

        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            // Also the tables that did not exist yet when the copy was made.
            foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $pdo->exec('DROP TABLE '.self::name($table));
            }
            while (($line = gzgets($file)) !== false) {
                $line = rtrim($line, "\r\n");
                if ($line !== '' && ! str_starts_with($line, '--')) {
                    $pdo->exec($line);
                }
            }
        } finally {
            gzclose($file);
            DB::purge('backup');
        }
    }

    /** @return list<string> */
    private static function settings(): array
    {
        return ['SET NAMES utf8mb4', "SET time_zone = '+00:00'", "SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO'", 'SET FOREIGN_KEY_CHECKS = 0'];
    }

    private static function name(string $name): string
    {
        return '`'.str_replace('`', '``', $name).'`';
    }

    /** A connection of its own, because its settings must not reach the rest of the platform. */
    private static function connect(?string $database = null, bool $buffered = true): Connection
    {
        $settings = config('database.connections.'.config('database.default'));
        if (! in_array($settings['driver'], ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Copies are made of MySQL and MariaDB only.');
        }
        $settings['database'] = $database ?? $settings['database'];
        $settings['options'] = array_replace($settings['options'], [PDO::ATTR_PERSISTENT => false, Mysql::ATTR_USE_BUFFERED_QUERY => $buffered]);
        config(['database.connections.backup' => $settings]);
        DB::purge('backup');

        return DB::connection('backup');
    }
}
