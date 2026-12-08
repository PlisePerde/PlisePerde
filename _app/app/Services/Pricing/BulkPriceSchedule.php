<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Exceptions\Pricing\BulkPriceException;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffAlerts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

/**
 * The life of a scheduled bulk price change: calling it off, judging it against today's prices and running the ones that are due.
 */
final readonly class BulkPriceSchedule
{
    public function __construct(private BulkPriceChange $changes) {}

    /**
     * Calls off a scheduled change before it runs. The row is locked, so a run that is just starting and this call cannot both
     * win.
     *
     * @throws BulkPriceException no reason, or the change is no longer waiting
     */
    public function cancel(string $publicId, string $reason, ?int $actorId): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw BulkPriceException::reasonRequired();
        }

        DB::transaction(function () use ($publicId, $reason, $actorId): void {
            $batch = DB::table('price_change_batches')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if ($batch->status !== 'scheduled') {
                throw BulkPriceException::notCancellable();
            }

            DB::table('price_change_batches')->where('id', $batch->id)->update(['status' => 'cancelled', 'cancel_reason' => Str::limit($reason, 480, ''), 'cancelled_at' => now(), 'cancelled_by_user_id' => $actorId, 'updated_at' => now()]);
        });
    }

    /**
     * What a waiting change would do if it ran now, from today's prices; nothing is written.
     *
     * @return list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}>
     */
    public function pendingPreview(string $publicId): array
    {
        $batch = DB::table('price_change_batches')->where('public_id', $publicId)->where('status', 'scheduled')->first();

        return $batch === null ? [] : $this->changes->rowsOf($batch);
    }

    /**
     * Runs the scheduled batches that are due; a failing batch is marked `failed` and the others still run.
     *
     * @return int batches applied
     */
    public function runDue(): int
    {
        $applied = 0;

        foreach (DB::table('price_change_batches')->where('status', 'scheduled')->where('run_at', '<=', now())->orderBy('id')->pluck('id') as $id) {
            try {
                if ($this->changes->run((int) $id)) {
                    $applied++;
                    $this->recordScheduledRun((int) $id);
                }
            } catch (Throwable $exception) {
                $this->markFailed((int) $id, $exception);
            }
        }

        return $applied;
    }

    /**
     * The run itself, by the scheduler and with no staff member behind it, is audited apart from the staff action that planned it.
     */
    private function recordScheduledRun(int $batchId): void
    {
        $batch = DB::table('price_change_batches')->where('id', $batchId)->first(['public_id', 'mode', 'run_at', 'created_by_user_id']);

        if ($batch instanceof stdClass) {
            app(AuditLogger::class)->record('pricing', 'bulk_price_scheduled_applied', 'Scheduled bulk price change applied', ['batch' => $batch->public_id, 'mode' => $batch->mode, 'planned_for' => $batch->run_at, 'planned_by_user_id' => $batch->created_by_user_id, 'items' => DB::table('price_change_items')->where('batch_id', $batchId)->count()]);
        }
    }

    /**
     * Keeps the reason on the batch, in words staff can read, and tells those who change prices: the old prices stay on sale.
     */
    private function markFailed(int $batchId, Throwable $exception): void
    {
        if (! $exception instanceof BulkPriceException) {
            report($exception);
        }

        $reason = $exception instanceof BulkPriceException ? $exception->userMessage() : (string) __('order_ops.bulk_price.unexpected_error');
        DB::table('price_change_batches')->where('id', $batchId)->update(['status' => 'failed', 'last_error' => Str::limit($reason, 480, ''), 'updated_at' => now()]);
        app(StaffAlerts::class)->toHolders('bulk_update_prices', new StaffNotice((string) __('order_ops.bulk_price.scheduled_failed', [], 'tr'), StaffNoticeLevel::Warning, $reason));
    }
}
