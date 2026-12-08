<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\Health\HealthAlerter;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\HealthMonitor;
use App\Services\Operations\Health\HealthSnapshot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:health')]
#[Description('Run the app-side health probes and route the findings by severity through the database-independent alert channel')]
final class OpsHealth extends Command
{
    public function handle(HealthMonitor $monitor, HealthAlerter $alerter, HealthSnapshot $snapshot): int
    {
        $findings = $monitor->check();
        // The cache may live in the database that is down; the alert below must still go out.
        rescue(static fn () => $snapshot->store($findings));

        // The alerter also sees an empty run: that is when it reports earlier alerts as resolved.
        $alerter->alert($findings);

        if ($findings === []) {
            $this->components->info('All probes are green.');

            return self::SUCCESS;
        }

        foreach ($findings as $finding) {
            $this->components->error($finding->line());
        }

        return array_filter($findings, static fn (HealthFinding $finding): bool => $finding->severity === HealthFinding::P1) === [] ? self::SUCCESS : self::FAILURE;
    }
}
