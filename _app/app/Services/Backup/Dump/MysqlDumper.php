<?php

declare(strict_types=1);

namespace App\Services\Backup\Dump;

use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\ExecutableFinder;

/**
 * `mysqldump --single-transaction --set-gtid-purged=OFF` (the two MySQL-only options are left out for a MariaDB client) (BCK-06; a GTID server must not write `SET @@GLOBAL.GTID_PURGED` into a dump that is loaded into a scratch database). Credentials go through a temporary 0600 option file, never the command line.
 * The failure message tells the operator how to fix a missing binary without pointing at a file the server does not have. The row counts
 * come from the dump file, the only place that shows what the snapshot of the other connection held.
 */
final readonly class MysqlDumper implements DatabaseDumper
{
    /**
     * @param  array<string, mixed>  $connection  a `database.connections.*` entry
     */
    public function __construct(private array $connection, private string $tempPath) {}

    /**
     * True when `$binary` is an executable file or can be found on PATH.
     */
    public static function binaryExists(string $binary): bool
    {
        return str_contains($binary, '/') ? is_executable($binary) : (new ExecutableFinder)->find($binary) !== null;
    }

    public function dump(string $targetPath): array
    {
        $options = new MysqlOptionsFile($this->connection, $this->tempPath);

        try {
            $binary = (string) config('ops_backup.dump.mysqldump_binary');
            $result = Process::timeout((int) config('ops_backup.dump.timeout_seconds'))->run([
                $binary,
                '--defaults-extra-file='.$options->path(),
                '--single-transaction',
                ...$this->isMariaDbClient($binary) ? [] : ['--set-gtid-purged=OFF', '--no-tablespaces'],
                '--routines',
                '--triggers',
                '--default-character-set=utf8mb4',
                '--result-file='.$targetPath,
                (string) $this->connection['database'],
            ]);
        } finally {
            $options->destroy();
        }

        if ($result->failed()) {
            throw new DumpFailed('mysqldump failed (exit '.$result->exitCode().'). If the binary is missing, install the MySQL client tools or set BACKUP_MYSQLDUMP_BINARY to its full path. '.trim($result->errorOutput()));
        }

        return (new MysqlDumpRowCounter)->count($targetPath);
    }

    /**
     * The MariaDB client does not know `--set-gtid-purged` and `--no-tablespaces`; passing them makes it refuse to run.
     */
    private function isMariaDbClient(string $binary): bool
    {
        return str_contains(Process::run([$binary, '--version'])->output(), 'MariaDB');
    }
}
