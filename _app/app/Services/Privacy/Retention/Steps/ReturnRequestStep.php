<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Free text, the refund account holder and the uploaded files of a closed return request (data-retention.md §2, IAD-52). The
 * request row, its lines, its status history and the refund records stay: they are financial records. The IBAN follows its own
 * shorter period (`privacy:purge-refund-accounts`).
 */
final class ReturnRequestStep extends PeriodStep
{
    public function key(): string
    {
        return 'returns';
    }

    protected function setting(): string
    {
        return 'request_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('returns')->whereNotNull('closed_at')->where('closed_at', '<', $cutoff)
            ->where(static fn (Builder $personal): Builder => $personal->whereNotNull('customer_note')->orWhereNotNull('refund_account_name')
                ->orWhereExists(static fn (Builder $files): Builder => $files->from('return_files')->whereColumn('return_files.return_id', 'returns.id'))
                ->orWhereExists(static fn (Builder $photos): Builder => $photos->from('return_items')->whereColumn('return_items.return_id', 'returns.id')->whereNotNull('return_items.inspection_photo_path')));
    }

    protected function endBatch(array $ids): void
    {
        $paths = DB::table('return_files')->whereIn('return_id', $ids)->pluck('path')->all();
        // The inspection photo and note of a line describe the goods, but a photo may show the home: it goes with the files.
        $inspectionPhotos = DB::table('return_items')->whereIn('return_id', $ids)->whereNotNull('inspection_photo_path')->pluck('inspection_photo_path')->all();

        DB::transaction(static function () use ($ids): void {
            DB::table('return_files')->whereIn('return_id', $ids)->delete();
            DB::table('return_items')->whereIn('return_id', $ids)->update(['inspection_photo_path' => null]);
            DB::table('returns')->whereIn('id', $ids)->update(['customer_note' => null, 'refund_account_name' => null]);
        });
        Storage::disk('local')->delete([...$paths, ...$inspectionPhotos]);
    }
}
