<?php

declare(strict_types=1);

namespace App\Filament\Support;

use BackedEnum;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The two views of a moderation queue: what waits (opened first) and everything.
 */
final class ModerationQueueTabs
{
    public const string PENDING = 'pending';

    /**
     * @param  class-string<Model>  $model
     * @return array<string, Tab>
     */
    public static function for(string $model, BackedEnum $pending): array
    {
        $narrow = static function (Builder $query) use ($pending): Builder {
            $query->getQuery()->where($query->getModel()->getTable().'.status', $pending->value);

            return $query;
        };

        return [
            self::PENDING => Tab::make(__('order_ops.moderation.pending'))->modifyQueryUsing($narrow)->badge(static fn (): ?int => $narrow($model::query())->count() ?: null)->badgeColor('warning'),
            'all' => Tab::make(__('order_ops.moderation.all')),
        ];
    }

    /**
     * The waiting view serves the longest wait first; everything else shows the newest first.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function order(Builder $query, ?string $tab): Builder
    {
        $query->getQuery()->orderBy($query->getModel()->getTable().'.id', $tab === self::PENDING ? 'asc' : 'desc');

        return $query;
    }
}
