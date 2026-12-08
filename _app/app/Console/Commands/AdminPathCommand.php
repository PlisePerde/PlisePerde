<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Routing\AdminPath;
use App\Services\Routing\AdminPathChanger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('admin:path {path? : The new admin path} {--reset : Restore the default admin path}')]
#[Description('Show, change or reset the admin path (console recovery, SET-13, routing.md §6.2)')]
final class AdminPathCommand extends Command
{
    public function handle(AdminPath $adminPath, AdminPathChanger $changer): int
    {
        if ($this->option('reset')) {
            $this->components->info('Admin path reset to '.$changer->resetToDefault());

            return self::SUCCESS;
        }

        $path = $this->argument('path');

        if (! is_string($path)) {
            $this->line($adminPath->current());

            return self::SUCCESS;
        }

        try {
            $changer->change($path);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Admin path changed to '.$path);

        return self::SUCCESS;
    }
}
