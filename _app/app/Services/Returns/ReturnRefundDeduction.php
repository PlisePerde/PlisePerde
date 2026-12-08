<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\MoneyFormatter;
use Illuminate\Support\Facades\DB;

/**
 * An agreed deduction from the refund of a return (TD-229): the returned lines are paid back less this amount, decided with a
 * written reason before the money moves and never above the value of the returned lines. The deduction is shared over the lines in
 * proportion to their value, so every refund path (card, bank, amount shown to staff) pays the same figure.
 */
final readonly class ReturnRefundDeduction
{
    public function __construct(private ReturnShares $shares, private AuditLogger $audit) {}

    public function isOpen(string $status): bool
    {
        return $status === ReturnStatus::Inspected->value;
    }

    /**
     * What the returned lines are worth before any deduction.
     */
    public function ceiling(string $returnPublicId): int
    {
        return array_sum($this->shares->lines((int) DB::table('returns')->where('public_id', $returnPublicId)->value('id'), 'total_minor'));
    }

    public function set(string $returnPublicId, int $deductionMinor, string $note, User $actor): void
    {
        if ($deductionMinor < 0 || ($deductionMinor > 0 && trim($note) === '')) {
            throw ReturnRequestException::noteRequired();
        }

        DB::transaction(function () use ($returnPublicId, $deductionMinor, $note, $actor): void {
            $return = ReturnRequest::query()->where('public_id', $returnPublicId)->lockForUpdate()->firstOrFail();

            if (! $this->isOpen($return->status)) {
                throw ReturnRequestException::notAllowed($return->status, 'refund_deduction');
            }

            if ($deductionMinor > ($ceiling = $this->ceiling($returnPublicId))) {
                throw ReturnRequestException::deductionTooHigh(app(MoneyFormatter::class)->formatMinor($ceiling, (string) DB::table('orders')->where('id', $return->order_id)->value('currency_code'), app()->getLocale()));
            }

            DB::table('returns')->where('id', $return->id)->update(['refund_deduction_minor' => $deductionMinor, 'refund_deduction_note' => $deductionMinor === 0 ? null : trim($note), 'updated_at' => now()]);
            $this->audit->record('returns', 'refund_deduction_set', 'Return refund deduction decided', ['return' => $return->public_id, 'deduction_minor' => $deductionMinor, 'note' => trim($note)], $return, $actor);
        });
    }

    /**
     * Takes the deduction off the per-line refund amounts, proportionally; the last kuruş of rounding goes to the largest line.
     *
     * @param  array<int, int>  $amounts  order_item_id => gross amount
     * @return array<int, int>
     */
    public function apply(array $amounts, int $deductionMinor): array
    {
        $total = array_sum($amounts);
        $deduction = min(max(0, $deductionMinor), $total);

        if ($deduction === 0 || $total === 0 || $amounts === []) {
            return $amounts;
        }

        $cuts = [];

        foreach ($amounts as $itemId => $amount) {
            $cuts[$itemId] = intdiv($amount * $deduction, $total);
        }

        $rest = $deduction - array_sum($cuts);
        $largest = array_keys($amounts, max($amounts), true)[0];
        $cuts[$largest] += $rest;

        return $this->subtract($amounts, $cuts);
    }

    /**
     * @param  array<int, int>  $amounts
     * @param  array<int, int>  $cuts
     * @return array<int, int>
     */
    private function subtract(array $amounts, array $cuts): array
    {
        $left = [];

        foreach ($amounts as $itemId => $amount) {
            $left[$itemId] = $amount - $cuts[$itemId];
        }

        return $left;
    }
}
