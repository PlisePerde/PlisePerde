<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\BankTransferStatus;
use App\Models\BankTransferPayment;
use App\Settings\PaymentSettings;
use Illuminate\Database\Eloquent\Builder;

/**
 * The review deadline of a reported bank transfer (ODM-34): a transfer in `transfer_received` that no operator decided within
 * `payments.receipt_review_hours` of the newest receipt (or of the report itself when there is none) stays open and is "overdue".
 * The bank transfer list filter and the dashboard widget both read this one rule.
 */
final class TransferReviewDeadline
{
    private const string REPORTED_AT = 'coalesce((select max(r.uploaded_at) from bank_transfer_receipts r where r.bank_transfer_payment_id = bank_transfer_payments.id), bank_transfer_payments.updated_at)';

    /**
     * Only the reported transfers whose review is overdue.
     *
     * @param  Builder<BankTransferPayment>  $query
     * @return Builder<BankTransferPayment>
     */
    public static function overdue(Builder $query): Builder
    {
        return $query->where('status', BankTransferStatus::TransferReceived->value)->whereRaw(self::REPORTED_AT.' < ?', [self::cutoff()]);
    }

    /**
     * Adds a boolean `review_overdue` column to every row of the query.
     *
     * @param  Builder<BankTransferPayment>  $query
     * @return Builder<BankTransferPayment>
     */
    public static function withOverdueColumn(Builder $query): Builder
    {
        return $query->selectRaw('(bank_transfer_payments.status = ? and '.self::REPORTED_AT.' < ?) as review_overdue', [BankTransferStatus::TransferReceived->value, self::cutoff()]);
    }

    private static function cutoff(): string
    {
        return now()->subHours(app(PaymentSettings::class)->receipt_review_hours)->format('Y-m-d H:i:s');
    }
}
