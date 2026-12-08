<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Enums\AppointmentStatus;
use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Contact, address and signature of a closed visit once the warranty and service period is over (data-retention.md §2). The
 * visit, its dates and outcome stay; the photos have their own setting (privacy:purge-installation-photos).
 */
final class AppointmentContactStep extends PeriodStep
{
    public function key(): string
    {
        return 'appointments';
    }

    protected function setting(): string
    {
        return 'service_record_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('appointments')->where('contact_name', '!=', OrderContactStep::ANONYMOUS_FIRST_NAME)
            ->whereIn('status', [AppointmentStatus::Completed->value, AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value])
            ->whereRaw('coalesce(scheduled_end_at, updated_at, created_at) < ?', [$cutoff->toDateTimeString()]);
    }

    protected function endBatch(array $ids): void
    {
        $signatures = DB::table('delivery_confirmations')->whereIn('appointment_id', $ids)->whereNotNull('signature_path')->pluck('signature_path')->all();

        DB::transaction(static function () use ($ids): void {
            DB::table('delivery_confirmations')->whereIn('appointment_id', $ids)->update(['signer_name' => null, 'signature_path' => null]);
            DB::table('appointments')->whereIn('id', $ids)->update(['contact_name' => OrderContactStep::ANONYMOUS_FIRST_NAME, 'contact_phone' => '-', 'contact_email' => null, 'address_snapshot' => null, 'note' => null, 'completion_report' => null]);
        });
        Storage::disk('local')->delete($signatures);
    }
}
