<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use App\Contracts\HealthProbe;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Runs the app-side probes of monitoring.md section 3 (`config('ops_alert.probes')`). Probes that need the database are skipped
 * while it is down, and a probe that breaks is reported instead of hiding the others. Outside-in measurements (uptime, SSL,
 * 5xx ratio, checkout and external TTFB times: M1, M3, M19, M20, M24) stay with the external service (MON-03).
 */
final readonly class HealthMonitor
{
    /**
     * @return list<HealthFinding>
     */
    public function check(): array
    {
        $databaseUp = $this->databaseIsUp();
        $findings = $databaseUp ? [] : [new HealthFinding(HealthFinding::P1, 'database', 'The database is unreachable.')];

        foreach ($this->probes() as $probe) {
            if (! $databaseUp && $probe->needsDatabase()) {
                continue;
            }

            try {
                array_push($findings, ...$probe->findings());
            } catch (Throwable $exception) {
                report($exception);
                $findings[] = new HealthFinding(HealthFinding::P2, 'probe', class_basename($probe).' could not run ('.class_basename($exception).').');
            }
        }

        return $findings;
    }

    /**
     * @return list<HealthProbe>
     */
    private function probes(): array
    {
        $probes = [];

        foreach (config()->array('ops_alert.probes') as $class) {
            $probe = is_string($class) ? app($class) : null;

            if (! $probe instanceof HealthProbe) {
                throw new InvalidArgumentException('config ops_alert.probes must list HealthProbe classes.');
            }

            $probes[] = $probe;
        }

        return $probes;
    }

    private function databaseIsUp(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
