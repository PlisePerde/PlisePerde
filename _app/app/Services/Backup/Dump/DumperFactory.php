<?php

declare(strict_types=1);

namespace App\Services\Backup\Dump;

use Illuminate\Database\DatabaseManager;

final readonly class DumperFactory
{
    public function __construct(private DatabaseManager $database) {}

    /**
     * Driver name of the default connection, recorded in the manifest.
     */
    public function driver(): string
    {
        return $this->database->connection()->getDriverName();
    }

    public function make(): DatabaseDumper
    {
        $connection = $this->database->connection();

        return match ($connection->getDriverName()) {
            'sqlite' => new SqliteDumper($connection),
            'mysql', 'mariadb' => $this->mysql((string) $connection->getName()),
            default => throw new DumpFailed('No dumper for the database driver '.$connection->getDriverName().'.'),
        };
    }

    /**
     * `mysqldump` when the host has the binary, the pure PHP dumper otherwise (DBS-02-0532).
     */
    private function mysql(string $name): DatabaseDumper
    {
        $config = $this->dumpConnectionConfig($name);

        return MysqlDumper::binaryExists((string) config('ops_backup.dump.mysqldump_binary'))
            ? new MysqlDumper($config, (string) config('ops_backup.temp_path'))
            : new PhpMysqlDumper($config);
    }

    /**
     * The `{name}_backup` account (its own DB_BACKUP_* credentials, OPS-02-0020) aimed at the database the live connection
     * uses right now: a parallel test run renames that database per process, and a dump must never read another one.
     *
     * @return array<string, mixed>
     */
    private function dumpConnectionConfig(string $name): array
    {
        $live = (array) config('database.connections.'.$name);
        $dedicated = config('database.connections.'.$name.'_backup');

        if (! is_array($dedicated)) {
            return $live;
        }

        return [...$dedicated, 'database' => $live['database'] ?? $dedicated['database'] ?? null];
    }
}
