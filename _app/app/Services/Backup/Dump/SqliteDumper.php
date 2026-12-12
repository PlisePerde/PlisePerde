<?php

declare(strict_types=1);

namespace App\Services\Backup\Dump;

use Illuminate\Database\Connection;
use Illuminate\Database\SQLiteConnection;
use PDO;

/**
 * Pure PHP SQL dump for SQLite (development and tests). A database file is first copied with `VACUUM INTO`, SQLite's way to
 * take a consistent copy of a live database (contract.md, "WAL ve dosya yerleşimi"), and the copy is dumped; an in-memory
 * database, or a caller already inside a transaction (where VACUUM is not allowed), is dumped inside one read transaction.
 * Schema first, then rows, then indexes, views and triggers.
 */
final readonly class SqliteDumper implements DatabaseDumper
{
    public function __construct(private Connection $connection) {}

    public function dump(string $targetPath): array
    {
        $file = $this->connection->getDatabaseName();
        $pdo = $this->connection->getPdo();

        if ($pdo->inTransaction() || ! is_file($file)) {
            return $this->dumpConnection($this->connection, $targetPath);
        }

        $copy = $targetPath.'.sqlite-copy';

        try {
            $pdo->exec('VACUUM INTO '.$pdo->quote($copy));

            return $this->dumpConnection(new SQLiteConnection(new PDO('sqlite:'.$copy, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]), $copy), $targetPath);
        } finally {
            if (is_file($copy)) {
                unlink($copy);
            }
        }
    }

    /**
     * @return array<string, int> table => rows written
     */
    private function dumpConnection(Connection $source, string $targetPath): array
    {
        $handle = fopen($targetPath, 'wb');

        if ($handle === false) {
            throw new DumpFailed('The dump file could not be created.');
        }

        $pdo = $source->getPdo();
        // One read transaction around the whole dump, so a write that arrives meanwhile cannot make the tables disagree (unless the caller already holds one).
        $ownsTransaction = ! $pdo->inTransaction() && $pdo->beginTransaction();

        try {
            $counts = $this->write($handle, $source, $pdo);
        } finally {
            fclose($handle);
            $this->endReadTransaction($pdo, $ownsTransaction);
        }

        ksort($counts);

        return $counts;
    }

    /**
     * The transaction only reads, so ending it is a rollback whether the dump succeeded or not.
     */
    private function endReadTransaction(PDO $pdo, bool $owned): void
    {
        if ($owned && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    /**
     * @param  resource  $handle
     * @return array<string, int>
     */
    private function write($handle, Connection $source, PDO $pdo): array
    {
        fwrite($handle, "-- sqlite dump\nPRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n");
        $counts = [];

        foreach ($this->objects($source, "type = 'table' AND name NOT LIKE 'sqlite_%'") as $table) {
            fwrite($handle, $table['sql'].";\n");
            $counts[$table['name']] = $this->writeRows($handle, $source, $pdo, $table['name']);
        }

        foreach ($this->objects($source, "type IN ('index', 'view', 'trigger') AND sql IS NOT NULL") as $object) {
            fwrite($handle, $object['sql'].";\n");
        }

        fwrite($handle, "COMMIT;\n");

        return $counts;
    }

    /**
     * @return list<array{name: string, sql: string}>
     */
    private function objects(Connection $source, string $condition): array
    {
        $rows = $source->select("SELECT name, sql FROM sqlite_master WHERE {$condition} AND sql IS NOT NULL ORDER BY rowid");

        return array_values(array_map(static function (object $row): array {
            $columns = (array) $row;

            return ['name' => (string) $columns['name'], 'sql' => (string) $columns['sql']];
        }, $rows));
    }

    /**
     * @param  resource  $handle
     * @return int rows written
     */
    private function writeRows($handle, Connection $source, PDO $pdo, string $table): int
    {
        $quotedTable = $this->quote($table);
        $columns = $this->writableColumns($source, $table);
        $names = implode(',', array_map($this->quote(...), $columns));
        $rows = 0;

        foreach ($source->cursor("SELECT {$names} FROM {$quotedTable}") as $row) {
            $values = array_map(fn (mixed $value): string => $this->literal($pdo, $value), (array) $row);
            fwrite($handle, "INSERT INTO {$quotedTable} ({$names}) VALUES (".implode(',', $values).");\n");
            $rows++;
        }

        return $rows;
    }

    /**
     * Columns an INSERT may name: hidden and generated columns (table_xinfo hidden is not 0) are computed again on restore.
     *
     * @return list<string>
     */
    private function writableColumns(Connection $source, string $table): array
    {
        $columns = [];

        foreach ($source->select('PRAGMA table_xinfo('.$this->quote($table).')') as $column) {
            $info = (array) $column;

            if ((int) $info['hidden'] === 0) {
                $columns[] = (string) $info['name'];
            }
        }

        return $columns;
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }

    private function literal(PDO $pdo, mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_int($value) => (string) $value,
            is_float($value) => var_export($value, true),
            is_string($value) && ! mb_check_encoding($value, 'UTF-8') => "X'".bin2hex($value)."'",
            default => (string) $pdo->quote((string) $value),
        };
    }
}
