<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Backup\BackupPruner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('backup:clean')]
#[Description('Apply the retention policy to every backup type and destination')]
final class BackupClean extends Command
{
    public function handle(BackupPruner $pruner): int
    {
        $this->components->info($pruner->prune().' expired archive(s) deleted.');

        return self::SUCCESS;
    }
}
