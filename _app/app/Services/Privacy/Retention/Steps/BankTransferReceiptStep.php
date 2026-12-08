<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Models\BankTransferReceipt;
use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The uploaded bank receipt (data-retention.md §2): the file leaves the private disk, the row stays as the record that one was
 * given. A row whose file is gone carries `purged:{id}`, so the path stays unique (`uq_bt_rcpt_path`). It is kept as long as
 * the order records.
 */
final class BankTransferReceiptStep extends PeriodStep
{
    public function key(): string
    {
        return 'bank_transfer_receipts';
    }

    protected function setting(): string
    {
        return 'order_personal_data_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('bank_transfer_receipts')->where('uploaded_at', '<', $cutoff)->where('path', 'not like', BankTransferReceipt::ERASED_PATH_PREFIX.'%');
    }

    protected function endBatch(array $ids): void
    {
        foreach (DB::table('bank_transfer_receipts')->whereIn('id', $ids)->pluck('path', 'id') as $id => $path) {
            Storage::disk('local')->delete((string) $path);
            DB::table('bank_transfer_receipts')->where('id', $id)->update(['path' => BankTransferReceipt::ERASED_PATH_PREFIX.$id, 'original_name' => '-', 'note' => null]);
        }
    }
}
