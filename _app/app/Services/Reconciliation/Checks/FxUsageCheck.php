<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Settings\RegionSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Daily exchange rate report: a foreign-currency order must name a rate that was fresh when the order was taken (BLG-15);
 * an order created after its rate was already too old is listed.
 */
final readonly class FxUsageCheck implements ReconciliationCheck
{
    public const string KEY = 'fx_usage';

    public function __construct(private RegionSettings $regions) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $maxHours = $this->regions->fx_stale_after_hours;
        $rows = DB::table('orders as o')
            ->join('fx_rates as f', 'f.id', '=', 'o.fx_rate_id')
            ->where('o.created_at', '>=', now()->subDays(config()->integer('reconciliation.order_window_days')))
            ->select('o.public_id', 'o.created_at', 'f.fetched_at')
            ->orderBy('o.id')->get();

        $differences = [];

        foreach ($rows as $row) {
            $age = (int) Carbon::parse((string) $row->fetched_at)->diffInHours(Carbon::parse((string) $row->created_at));

            if ($age > $maxHours) {
                $differences[] = new Difference('order:'.$row->public_id, 'stale_rate_used', $maxHours, $age);
            }
        }

        return $differences;
    }
}
