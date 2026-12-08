<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreReviews\Widgets;

use App\Enums\ModerationStatus;
use App\Filament\Resources\StoreReviews\StoreReviewResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/**
 * The averages of the approved store reviews, overall and per part (AD-02).
 */
final class StoreReviewSummaryWidget extends StatsOverviewWidget
{
    private const array PARTS = ['rating', 'delivery_rating', 'communication_rating', 'installation_rating'];

    #[\Override]
    protected static bool $isDiscovered = false;

    public static function canView(): bool
    {
        return StoreReviewResource::canViewAny();
    }

    /**
     * The average with one decimal, rounded half up in whole numbers.
     */
    private static function oneDecimal(int $sum, int $count): string
    {
        $tenths = intdiv($sum * 20 + $count, 2 * $count);

        return intdiv($tenths, 10).','.($tenths % 10);
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        abort_unless(self::canView(), 403);
        $columns = implode(', ', array_map(static fn (string $part): string => "sum({$part}) as {$part}_sum, count({$part}) as {$part}_count", self::PARTS));
        // An aggregate always answers with exactly one row.
        $row = (array) DB::table('store_reviews')->where('status', ModerationStatus::Approved->value)->selectRaw($columns)->first();

        return array_map(static function (string $part) use ($row): Stat {
            $count = (int) ($row[$part.'_count'] ?? 0);

            return Stat::make((string) __('order_ops.store_reviews.'.$part), $count === 0 ? '—' : self::oneDecimal((int) $row[$part.'_sum'], $count))
                ->description((string) __('order_ops.store_reviews.count', ['count' => $count]));
        }, self::PARTS);
    }
}
