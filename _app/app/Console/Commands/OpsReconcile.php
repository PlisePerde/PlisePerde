<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Reconciliation\ReconciliationChecks;
use App\Services\Reconciliation\ReconciliationSweep;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:reconcile {check?* : check keys of monitoring.md section 4; without one every check runs}')]
#[Description('Run the reconciliation reports and keep their findings for the staff review list')]
final class OpsReconcile extends Command
{
    public function handle(ReconciliationChecks $registry, ReconciliationSweep $sweep): int
    {
        $checks = $registry->all();
        $requested = (array) $this->argument('check');
        $unknown = array_diff($requested, array_keys($checks));

        if ($unknown !== []) {
            $this->components->error('Unknown check: '.implode(', ', $unknown).'. Known: '.implode(', ', array_keys($checks)).'.');

            return self::INVALID;
        }

        $status = self::SUCCESS;

        foreach ($sweep->run($requested === [] ? $checks : array_intersect_key($checks, array_flip($requested))) as $key => $count) {
            if ($count === 0) {
                $this->components->info($key.': consistent');

                continue;
            }

            $this->components->error($count === null ? $key.': the report failed, see the log' : $key.': '.$count.' difference(s)');
            $status = self::FAILURE;
        }

        return $status;
    }
}
