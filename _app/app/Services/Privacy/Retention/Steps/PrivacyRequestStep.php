<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * An answered data-subject request after its period: the account link, handler note and scope snapshot are removed; the
 * subject key, kind and dates stay as the proof that it was answered in time (data-retention.md §2, §4.3).
 */
final class PrivacyRequestStep extends PeriodStep
{
    public function key(): string
    {
        return 'privacy_requests';
    }

    protected function setting(): string
    {
        return 'request_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('privacy_requests')->whereNotNull('completed_at')->where('completed_at', '<', $cutoff)
            ->where(static fn (Builder $query) => $query->whereNotNull('user_id')->orWhereNotNull('note')->orWhereNotNull('erasure_scope_snapshot'));
    }

    protected function endBatch(array $ids): void
    {
        DB::table('privacy_requests')->whereIn('id', $ids)->update(['user_id' => null, 'note' => null, 'erasure_scope_snapshot' => null]);
    }
}
