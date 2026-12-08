<?php

declare(strict_types=1);

namespace App\Services\Production;

use Illuminate\Support\Facades\DB;

/**
 * Which production jobs already had a sheet printed (F-01). A print is recorded after the file was made; the next sheet of
 * that job says it is a reprint.
 */
final class CutSheetPrints
{
    /**
     * The jobs a sheet of this order would show.
     *
     * @return list<int>
     */
    public function jobIdsOf(int $orderId): array
    {
        return array_values(array_map(intval(...), DB::table('production_jobs')->where('order_id', $orderId)->orderBy('id')->pluck('id')->all()));
    }

    public function wasPrinted(int $jobId): bool
    {
        return DB::table('cut_sheet_prints')->where('production_job_id', $jobId)->exists();
    }

    /**
     * @param  list<int>  $jobIds
     */
    public function record(array $jobIds, ?int $userId): void
    {
        DB::transaction(function () use ($jobIds, $userId): void {
            foreach ($jobIds as $jobId) {
                DB::table('cut_sheet_prints')->insert(['production_job_id' => $jobId, 'printed_at' => now(), 'printed_by_user_id' => $userId, 'is_reprint' => $this->wasPrinted($jobId)]);
            }
        });
    }
}
