<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests;

use App\Models\ReturnRequest;
use App\Services\Returns\RefundDeadlines;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The statutory refund day of a withdrawal as the list and the record show it (MSF-15).
 */
final class RefundDueColumn
{
    public static function daysLeft(ReturnRequest $record): ?int
    {
        $requestedAt = $record->getAttribute('requested_at');
        $refunded = $record->getAttribute('has_refund') ?? DB::table('refunds')->where('return_id', $record->id)->exists();

        return app(RefundDeadlines::class)->daysLeftOf((string) $record->reason_code, (string) $record->getRawOriginal('status'), $requestedAt === null ? null : CarbonImmutable::parse((string) $record->getRawOriginal('requested_at'), 'UTC'), (bool) $refunded);
    }

    public static function text(ReturnRequest $record): ?string
    {
        $days = self::daysLeft($record);

        return match (true) {
            $days === null => null,
            $days < 0 => (string) __('refund_due.overdue', ['days' => -$days]),
            default => (string) __('refund_due.days_left', ['days' => $days]),
        };
    }

    public static function color(ReturnRequest $record): string
    {
        $days = self::daysLeft($record);

        return match (true) {
            $days === null => 'gray',
            $days < 0 => 'danger',
            app(RefundDeadlines::class)->isDueSoon($days) => 'warning',
            default => 'gray',
        };
    }
}
