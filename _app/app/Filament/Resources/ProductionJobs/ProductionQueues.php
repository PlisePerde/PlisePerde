<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs;

use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Services\Localization\ShopClock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The work queues of the production list; a day is the shop's day (blueprint admin-findings-fix, AS-03).
 */
final class ProductionQueues
{
    public const array NAMES = ['open', 'today', 'overdue', 'unplanned', 'replan', 'quality', 'rework'];

    /** Jobs whose workshop work is not finished. */
    private const array UNFINISHED = ['queued', 'scheduled', 'in_progress', 'rework'];

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, string $queue): Builder
    {
        $today = app(ShopClock::class)->today();
        $base = $query->getQuery();

        match ($queue) {
            'today' => $base->whereIn('status', self::UNFINISHED)->whereDate('scheduled_date', $today),
            'overdue' => $base->whereIn('status', self::UNFINISHED)->whereDate('scheduled_date', '<', $today),
            'unplanned' => $base->whereIn('status', self::UNFINISHED)->whereNull('scheduled_date'),
            'replan' => $base->whereIn('status', self::UNFINISHED)->whereIn('needs_replanning', [true]),
            'quality' => $base->whereIn('status', [ProductionJobStatus::Done->value]),
            'rework' => $base->whereIn('status', [ProductionJobStatus::Rework->value]),
            default => $base->whereIn('status', [...self::UNFINISHED, ProductionJobStatus::Done->value]),
        };

        if (! in_array($queue, ['quality', 'rework'], true)) {
            // A job of an order that already left the workshop (completed, shipped, cancelled) is not work to do (TD-220).
            $base->whereIn('order_id', DB::table('orders')->whereIn('status', OrderStatus::unpackedValues())->select('id'));
        }

        return $query;
    }
}
