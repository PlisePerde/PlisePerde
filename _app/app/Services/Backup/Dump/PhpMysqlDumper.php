<?php

declare(strict_types=1);

namespace App\Services\Backup\Dump;

use PDO;
use Pdo\Mysql;
use PDOException;
use PDOStatement;

/**
 * Pure PHP MySQL dump for hosts without the `mysqldump` binary (DBS-02-0532). One REPEATABLE READ snapshot covers every table,
 * rows are streamed (never held in memory) and written as one `INSERT ... VALUES (...),(...);` line per batch, the same shape
 * `MysqlDumpRowCounter` reads. Schema first, then rows, then views, routines and triggers; the file loads with the `mysql` client.
 */
final readonly class PhpMysqlDumper implements DatabaseDumper
{
    private const int ROWS_PER_INSERT = 200;

    /**
     * @param  array<string, mixed>  $connection  a `database.connections.*` entry
     */
    public function __construct(private array $connection) {}

    public function dump(string $targetPath): array
    {
        $handle = fopen($targetPath, 'wb');

        if ($handle === false) {
            throw new DumpFailed('The dump file could not be created.');
        }

        try {
            $pdo = $this->open();
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
            $counts = $this->write($handle, $pdo);
            $pdo->exec('ROLLBACK');
        } catch (PDOException $exception) {
            throw new DumpFailed('The PHP MySQL dump failed: '.$exception->getMessage(), previous: $exception);
        } finally {
            fclose($handle);
        }

        ksort($counts);

        return $counts;
    }

    private function open(): PDO
    {
        $socket = (string) ($this->connection['unix_socket'] ?? '');
        $target = $socket !== ''
            ? 'unix_socket='.$socket
            : 'host='.($this->connection['host'] ?? '127.0.0.1').';port='.($this->connection['port'] ?? 3306);

        return new PDO(
            'mysql:'.$target.';dbname='.$this->connection['database'].';charset=utf8mb4',
            (string) ($this->connection['username'] ?? ''),
            (string) ($this->connection['password'] ?? ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => true,
                Mysql::ATTR_USE_BUFFERED_QUERY => false,
            ],
        );
    }

    /**
     * @param  resource  $handle
     * @return array<string, int>
     */
    private function write($handle, PDO $pdo): array
    {
        fwrite($handle, "-- MySQL dump (php)\n/*!40101 SET NAMES utf8mb4 */;\n/*!40014 SET FOREIGN_KEY_CHECKS=0 */;\n/*!40101 SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;\n");
        $counts = [];
        $tables = $this->objects($pdo, 'BASE TABLE');

        foreach ($tables as $table) {
            fwrite($handle, "DROP TABLE IF EXISTS {$this->quote($table)};\n".$this->createStatement($pdo, 'TABLE', $table).";\n");
        }

        foreach ($tables as $table) {
            $counts[$table] = $this->writeRows($handle, $pdo, $table);
        }

        foreach ($this->objects($pdo, 'VIEW') as $view) {
            fwrite($handle, "DROP VIEW IF EXISTS {$this->quote($view)};\n".$this->createStatement($pdo, 'VIEW', $view, 'Create View').";\n");
        }

        $this->writeTriggers($handle, $pdo);
        fwrite($handle, "/*!40014 SET FOREIGN_KEY_CHECKS=1 */;\n");

        return $counts;
    }

    /**
     * @return list<string>
     */
    private function objects(PDO $pdo, string $type): array
    {
        $statement = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ? ORDER BY TABLE_NAME');
        $statement->execute([$type]);

        return array_values(array_map(strval(...), $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    private function createStatement(PDO $pdo, string $kind, string $name, string $column = 'Create Table'): string
    {
        $row = $this->query($pdo, "SHOW CREATE {$kind} {$this->quote($name)}")->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? (string) $row[$column] : throw new DumpFailed("SHOW CREATE {$kind} returned nothing for {$name}.");
    }

    /**
     * @param  resource  $handle
     */
    private function writeTriggers($handle, PDO $pdo): void
    {
        $names = $this->query($pdo, 'SHOW TRIGGERS')->fetchAll(PDO::FETCH_COLUMN);

        foreach ($names as $name) {
            $create = $this->createStatement($pdo, 'TRIGGER', (string) $name, 'SQL Original Statement');
            fwrite($handle, "DROP TRIGGER IF EXISTS {$this->quote((string) $name)};\nDELIMITER ;;\n{$create};;\nDELIMITER ;\n");
        }
    }

    /**
     * @param  resource  $handle
     * @return int rows written
     */
    private function writeRows($handle, PDO $pdo, string $table): int
    {
        $columns = implode(',', array_map($this->quote(...), $this->writableColumns($pdo, $table)));
        $rows = $this->query($pdo, "SELECT {$columns} FROM {$this->quote($table)}");

        $batch = [];
        $written = 0;

        while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
            $batch[] = '('.implode(',', array_map(fn (mixed $value): string => $this->literal($pdo, $value), $row)).')';
            $written++;

            if (count($batch) === self::ROWS_PER_INSERT) {
                $this->flush($handle, $table, $columns, $batch);
                $batch = [];
            }
        }

        $this->flush($handle, $table, $columns, $batch);

        return $written;
    }

    /**
     * @param  resource  $handle
     * @param  list<string>  $batch
     */
    private function flush($handle, string $table, string $columns, array $batch): void
    {
        if ($batch !== []) {
            fwrite($handle, "INSERT INTO {$this->quote($table)} ({$columns}) VALUES ".implode(',', $batch).";\n");
        }
    }

    /**
     * Columns an INSERT may name: generated (virtual or stored) columns are computed again on restore and cannot be written.
     *
     * @return list<string>
     */
    private function writableColumns(PDO $pdo, string $table): array
    {
        $statement = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND EXTRA NOT LIKE '%GENERATED%' AND COALESCE(GENERATION_EXPRESSION, '') = '' ORDER BY ORDINAL_POSITION");
        $statement->execute([$table]);

        return array_values(array_map(strval(...), $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    private function literal(PDO $pdo, mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_int($value) => (string) $value,
            is_string($value) && ! mb_check_encoding($value, 'UTF-8') => '0x'.bin2hex($value),
            default => (string) $pdo->quote((string) $value),
        };
    }

    private function query(PDO $pdo, string $sql): PDOStatement
    {
        return $pdo->query($sql) ?: throw new DumpFailed('The PHP MySQL dump could not run: '.$sql);
    }

    private function quote(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
