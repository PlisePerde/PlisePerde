<?php

declare(strict_types=1);

namespace App\Services\Operations;

/**
 * The crontab line that drives the Laravel scheduler every minute (docs/10-operations/hosting-plesk.md §5). The PHP binary is `ops.php_cli` when set, else the one running the command.
 */
final readonly class SchedulerCronEntry
{
    private const string EVERY_MINUTE = '* * * * *';

    public function line(): string
    {
        return sprintf(
            '%s cd %s && %s artisan schedule:run >> /dev/null 2>&1',
            self::EVERY_MINUTE,
            escapeshellarg(base_path()),
            escapeshellarg($this->php()),
        );
    }

    private function php(): string
    {
        $configured = config()->string('ops.php_cli');

        return $configured !== '' ? $configured : PHP_BINARY;
    }
}
