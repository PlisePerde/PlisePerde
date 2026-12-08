<?php

declare(strict_types=1);

namespace App\Services\Backup\Restore;

use App\Services\Backup\BackupException;
use App\Services\Backup\Dump\MysqlOptionsFile;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Process;

/**
 * Loads a dump into a throwaway database and compares row counts with the manifest. The live database is never
 * touched: SQLite uses a temporary file, MySQL a `{database}_rehearsal_{random}` schema that is dropped afterwards.
 */
final readonly class ScratchDatabase
{
    private const string CONNECTION = 'rehearsal';

    public function __construct(private DatabaseManager $database) {}

    /**
     * @param  array<string, mixed>  $expectedCounts  table => rows from the manifest
     * @param  (Closure(Connection): void)|null  $inspect  runs on the restored copy before it is dropped
     * @return list<string> mismatches; empty means the restore matches the manifest
     */
    public function restoreAndCompare(string $dumpPath, array $expectedCounts, string $driver, ?Closure $inspect = null): array
    {
        return match ($driver) {
            'sqlite' => $this->viaSqlite($dumpPath, $expectedCounts, $inspect),
            'mysql', 'mariadb' => $this->viaMysql($dumpPath, $expectedCounts, $inspect),
            default => throw new BackupException('Cannot rehearse a dump of driver "'.$driver.'".'),
        };
    }

    /**
     * @param  array<string, mixed>  $expected
     * @param  (Closure(Connection): void)|null  $inspect
     * @return list<string>
     */
    private function viaSqlite(string $dumpPath, array $expected, ?Closure $inspect): array
    {
        $file = $dumpPath.'.sqlite';
        touch($file);
        config(['database.connections.'.self::CONNECTION => ['driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => false]]);

        try {
            $this->database->connection(self::CONNECTION)->getPdo()->exec((string) file_get_contents($dumpPath));

            return $this->compareAndInspect($expected, $inspect);
        } finally {
            $this->database->purge(self::CONNECTION);
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $expected
     * @param  (Closure(Connection): void)|null  $inspect
     * @return list<string>
     */
    private function viaMysql(string $dumpPath, array $expected, ?Closure $inspect): array
    {
        $base = (array) config('database.connections.'.$this->database->getDefaultConnection());
        $scratch = $base['database'].'_rehearsal_'.bin2hex(random_bytes(3));
        $options = new MysqlOptionsFile($base, (string) config('ops_backup.temp_path'));
        $binary = (string) config('ops_backup.dump.mysql_binary');
        $timeout = (int) config('ops_backup.dump.timeout_seconds');
        $defaults = '--defaults-extra-file='.$options->path();

        $input = null;

        try {
            $this->mysql([$binary, $defaults, '-e', 'CREATE DATABASE `'.$scratch.'` CHARACTER SET utf8mb4'], $timeout);
            $input = fopen($dumpPath, 'rb');
            $load = Process::timeout($timeout)->input($input)->run([$binary, $defaults, $scratch]);

            if ($load->failed()) {
                throw new BackupException('Loading the dump into the scratch database failed: '.trim($load->errorOutput()));
            }

            config(['database.connections.'.self::CONNECTION => [...$base, 'database' => $scratch]]);

            return $this->compareAndInspect($expected, $inspect);
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            $this->database->purge(self::CONNECTION);
            Process::timeout($timeout)->run([$binary, $defaults, '-e', 'DROP DATABASE IF EXISTS `'.$scratch.'`']);
            $options->destroy();
        }
    }

    /**
     * @param  array<string, mixed>  $expected
     * @param  (Closure(Connection): void)|null  $inspect
     * @return list<string>
     */
    private function compareAndInspect(array $expected, ?Closure $inspect): array
    {
        $mismatches = $this->compare($expected);
        $inspect?->__invoke($this->database->connection(self::CONNECTION));

        return $mismatches;
    }

    /**
     * @param  list<string>  $command
     */
    private function mysql(array $command, int $timeout): void
    {
        $result = Process::timeout($timeout)->run($command);

        if ($result->failed()) {
            throw new BackupException('The scratch database could not be prepared: '.trim($result->errorOutput()));
        }
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return list<string>
     */
    private function compare(array $expected): array
    {
        $connection = $this->database->connection(self::CONNECTION);
        $mismatches = [];

        foreach ($expected as $table => $count) {
            try {
                $actual = $connection->table((string) $table)->count();
            } catch (\Throwable) {
                $mismatches[] = $table.': missing after restore';

                continue;
            }

            if ($actual !== (int) $count) {
                $mismatches[] = $table.': expected '.$count.', restored '.$actual;
            }
        }

        return $mismatches;
    }
}
