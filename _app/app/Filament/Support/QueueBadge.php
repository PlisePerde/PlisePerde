<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Cache\RequestMemo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The "waiting for staff" count beside a menu item: nothing when the queue is empty, counted once per request however often
 * the navigation asks.
 */
final class QueueBadge
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $waiting
     */
    public static function of(Builder $waiting): ?string
    {
        $count = (int) app(RequestMemo::class)->remember('queue-badge:'.$waiting->getModel()->getTable(), static fn (): int => $waiting->count());

        return $count > 0 ? (string) $count : null;
    }
}
