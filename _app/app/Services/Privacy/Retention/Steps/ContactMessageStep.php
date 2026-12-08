<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Contact data and text of a handled contact message (data-retention.md §2).
 */
final class ContactMessageStep extends PeriodStep
{
    public function key(): string
    {
        return 'contact_messages';
    }

    protected function setting(): string
    {
        return 'request_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('contact_messages')->where('status', 'done')->where('handled_at', '<', $cutoff)->where('name', '!=', OrderContactStep::ANONYMOUS_FIRST_NAME);
    }

    protected function endBatch(array $ids): void
    {
        DB::table('contact_messages')->whereIn('id', $ids)->update(['name' => OrderContactStep::ANONYMOUS_FIRST_NAME, 'email' => null, 'phone' => null, 'preferred_time' => null, 'message' => null, 'internal_note' => null]);
    }
}
