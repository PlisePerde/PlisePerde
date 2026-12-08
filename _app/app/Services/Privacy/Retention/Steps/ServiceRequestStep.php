<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Contact data, free text and uploaded files of a closed service request (data-retention.md §2).
 */
final class ServiceRequestStep extends PeriodStep
{
    public function key(): string
    {
        return 'service_requests';
    }

    protected function setting(): string
    {
        return 'request_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('service_requests')->whereNotNull('closed_at')->where('closed_at', '<', $cutoff)->where('contact_name', '!=', OrderContactStep::ANONYMOUS_FIRST_NAME);
    }

    protected function endBatch(array $ids): void
    {
        $paths = DB::table('service_request_files')->whereIn('service_request_id', $ids)->pluck('path')->all();

        DB::transaction(static function () use ($ids): void {
            DB::table('service_request_files')->whereIn('service_request_id', $ids)->delete();
            DB::table('service_requests')->whereIn('id', $ids)->update(['contact_name' => OrderContactStep::ANONYMOUS_FIRST_NAME, 'contact_phone' => '-', 'contact_email' => null, 'description' => OrderContactStep::ANONYMOUS_FIRST_NAME]);
        });
        Storage::disk('local')->delete($paths);
    }
}
