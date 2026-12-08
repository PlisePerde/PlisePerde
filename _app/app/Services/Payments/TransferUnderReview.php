<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Settings\PaymentSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A bank transfer the customer reported (`transfer_received`) waits for a person, not for the clock (ODM-34): the three expiry
 * paths (transfer expiry, order expiry, reservation release) all skip it through this one rule. A transfer with an uploaded
 * receipt waits for the operator's decision; a bare "I paid" with no receipt holds the stock only for
 * `payments.declaration_grace_hours`, so nobody can keep material reserved without proof.
 */
final class TransferUnderReview
{
    private const string STATUS = 'transfer_received';

    /**
     * Order ids whose transfer is under review, as a sub-query for `whereNotIn('order_id', ...)`.
     */
    public static function orderIds(): Builder
    {
        return self::underReview()->select('order_id');
    }

    public static function exists(int $orderId): bool
    {
        return self::underReview()->where('order_id', $orderId)->exists();
    }

    /**
     * Payment ids of declarations without a receipt whose grace period is over: they expire like an unpaid transfer.
     */
    public static function lapsedDeclarationIds(): Builder
    {
        return self::reported()->whereNotNull('transfer_received_at')->where('transfer_received_at', '<=', self::graceCutoff())->whereNotExists(self::receipts())->select('bank_transfer_payments.id');
    }

    private static function underReview(): Builder
    {
        return self::reported()->where(fn (Builder $query) => $query->whereExists(self::receipts())->orWhereNull('transfer_received_at')->orWhere('transfer_received_at', '>', self::graceCutoff()));
    }

    private static function reported(): Builder
    {
        return DB::table('bank_transfer_payments')->where('bank_transfer_payments.status', self::STATUS);
    }

    private static function receipts(): \Closure
    {
        return fn (Builder $query) => $query->selectRaw('1')->from('bank_transfer_receipts')->whereColumn('bank_transfer_receipts.bank_transfer_payment_id', 'bank_transfer_payments.id');
    }

    private static function graceCutoff(): string
    {
        return now()->subHours(app(PaymentSettings::class)->declaration_grace_hours)->format('Y-m-d H:i:s');
    }
}
