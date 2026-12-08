<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Pseudonymous buyer keys of the first-purchase check (KMP-19a, ADR 0139): deleted 24 months after the order.
 */
final class BuyerKeyStep extends PeriodStep
{
    public function key(): string
    {
        return 'order_buyer_keys';
    }

    public function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subMonthsNoOverflow($this->periods->get($this->setting()));
    }

    protected function setting(): string
    {
        return 'buyer_key_retention_months';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('order_buyer_keys')->where('created_at', '<', $cutoff);
    }

    protected function endBatch(array $ids): void
    {
        DB::table('order_buyer_keys')->whereIn('id', $ids)->delete();
    }
}
