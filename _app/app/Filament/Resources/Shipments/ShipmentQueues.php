<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shipments;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Builder;

/**
 * The work queues of the shipment list (blueprint admin-findings-fix, Q-01).
 */
final class ShipmentQueues
{
    public const string PROBLEM = 'problem';

    public const array NAMES = [self::PROBLEM, 'waiting', 'on_the_way', 'stale'];

    public const array PROBLEM_STATUSES = ['delivery_failed', 'returned_to_sender'];

    private const array ON_THE_WAY = ['handed_over', 'in_transit', 'out_for_delivery'];

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, string $queue): Builder
    {
        $base = $query->getQuery();

        match ($queue) {
            self::PROBLEM => $base->whereIn('status', self::PROBLEM_STATUSES),
            'waiting' => $base->whereIn('status', [ShipmentStatus::Created->value]),
            'on_the_way' => $base->whereIn('status', self::ON_THE_WAY),
            // The tracking watch marked it as stuck and it has not arrived since.
            default => $base->whereNotNull('stale_alerted_at')->whereIn('status', [ShipmentStatus::Created->value, ...self::ON_THE_WAY]),
        };

        return $query;
    }

    public static function color(string $status): string
    {
        return match (true) {
            in_array($status, self::PROBLEM_STATUSES, true) => 'danger',
            $status === ShipmentStatus::Delivered->value => 'success',
            $status === ShipmentStatus::Cancelled->value => 'gray',
            $status === ShipmentStatus::Created->value => 'warning',
            default => 'info',
        };
    }
}
