<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cash-on-delivery refusals keyed by a pseudonym of the buyer (ADR 0139): deleted after 24 months.
 */
final class CodRefusalStep extends PeriodStep
{
    public function key(): string
    {
        return 'cash_on_delivery_refusals';
    }

    public function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subMonthsNoOverflow($this->periods->get($this->setting()));
    }

    protected function setting(): string
    {
        return 'cod_refusal_retention_months';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('cash_on_delivery_refusals')->where('created_at', '<', $cutoff);
    }

    protected function endBatch(array $ids): void
    {
        DB::table('cash_on_delivery_refusals')->whereIn('id', $ids)->delete();
    }
}
