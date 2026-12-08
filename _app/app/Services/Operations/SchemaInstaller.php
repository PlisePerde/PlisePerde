<?php

declare(strict_types=1);

namespace App\Services\Operations;

use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Contracts\Console\Kernel;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Live install step one (DPL-08, AC-DB-19): pending migrations forward only, then the idempotent reference seed.
 * Nothing here can drop, reset or wipe data, and no demo seeder is ever reached.
 */
final readonly class SchemaInstaller
{
    public function __construct(private Kernel $artisan) {}

    public function install(OutputInterface $output): void
    {
        $this->run('migrate', ['--force' => true], $output);
        $this->run('db:seed', ['--class' => ReferenceDataSeeder::class, '--force' => true], $output);
    }

    /**
     * @param  array<string, bool|string>  $parameters
     */
    private function run(string $command, array $parameters, OutputInterface $output): void
    {
        if ($this->artisan->call($command, $parameters, $output) !== 0) {
            throw new RuntimeException("The {$command} step failed.");
        }
    }
}
