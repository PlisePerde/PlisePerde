<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Data\Payments\PaymentFinding;
use App\Enums\ReconciliationStatus;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Reconciliation\Checks\InventoryCheck;
use Illuminate\Support\Facades\DB;

/**
 * Differences nobody has taken over yet (MON-06): M11 stock (P2), M12 payments (P1), M27 the other reports (P2). A finding a
 * member of staff acknowledged with a reason stops alerting; a later run resolves it when the numbers agree again.
 */
final class ReconciliationProbe implements HealthProbe
{
    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $open = DB::table('reconciliation_findings')->where('status', ReconciliationStatus::Open->value)
            ->select('check_key')->selectRaw('count(*) as total')->groupBy('check_key')->orderBy('check_key')->get();

        return array_values($open->map(static function (object $row): HealthFinding {
            [$severity, $code] = match (true) {
                $row->check_key === InventoryCheck::KEY => [HealthFinding::P2, 'M11'],
                in_array($row->check_key, PaymentFinding::CHECKS, true) => [HealthFinding::P1, 'M12'],
                default => [HealthFinding::P2, 'M27'],
            };

            return new HealthFinding($severity, $code, (int) $row->total.' open reconciliation difference(s) in the '.$row->check_key.' report.');
        })->all());
    }
}
