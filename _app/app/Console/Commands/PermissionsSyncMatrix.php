<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Authorization\RoleMatrixDrift;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('permissions:sync-matrix {--apply : Write the changes; without it the command only reports}')]
#[Description('Report (or with --apply fix) the staff roles whose permissions differ from the role matrix')]
final class PermissionsSyncMatrix extends Command
{
    public function handle(RoleMatrixDrift $drift): int
    {
        $report = $this->option('apply') ? $drift->apply() : $drift->report();

        if ($report === []) {
            $this->components->info('Every staff role equals the role matrix.');

            return self::SUCCESS;
        }

        foreach ($report as $role => $difference) {
            $this->components->twoColumnDetail($role, count($difference['missing']).' missing, '.count($difference['extra']).' extra');

            foreach ($difference['missing'] as $name) {
                $this->line('  + '.$name);
            }

            foreach ($difference['extra'] as $name) {
                $this->line('  - '.$name);
            }
        }

        $this->components->info($this->option('apply') ? 'Roles now equal the role matrix.' : 'Nothing was changed; run again with --apply to make the roles equal the matrix.');

        return $this->option('apply') ? self::SUCCESS : self::FAILURE;
    }
}
