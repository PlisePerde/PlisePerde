<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether a price or discount rule applies now, by the same window the price engine reads: it starts at `valid_from` and ends
 * at `valid_until` (U-03).
 */
final class RuleValidity
{
    private const array STATES = ['waiting' => 'warning', 'active' => 'success', 'expired' => 'gray'];

    /**
     * @return list<TextColumn>
     */
    public static function columns(): array
    {
        return [
            TextColumn::make('valid_from')->label(__('admin.coupons.starts'))->dateTime()->placeholder('—'),
            TextColumn::make('valid_until')->label(__('admin.coupons.ends'))->dateTime()->placeholder('—'),
            TextColumn::make('validity')->label(__('admin_common.status'))->badge()
                ->state(static fn (Model $record): string => self::of($record))
                ->formatStateUsing(static fn (string $state): string => (string) __('order_ops.group.validity.'.$state))
                ->color(static fn (string $state): string => self::STATES[$state]),
        ];
    }

    public static function filter(): SelectFilter
    {
        return SelectFilter::make('validity')->label(__('admin_common.status'))
            ->options(static fn (): array => collect(array_keys(self::STATES))->mapWithKeys(static fn (string $state): array => [$state => (string) __('order_ops.group.validity.'.$state)])->all())
            ->query(static function (Builder $query, array $data): Builder {
                $rows = $query->getQuery();
                $now = now();

                match ($data['value'] ?? null) {
                    'waiting' => $rows->where('valid_from', '>', $now),
                    'expired' => $rows->where('valid_until', '<=', $now),
                    'active' => $rows->where(static fn ($from) => $from->whereNull('valid_from')->orWhere('valid_from', '<=', $now))->where(static fn ($until) => $until->whereNull('valid_until')->orWhere('valid_until', '>', $now)),
                    default => null,
                };

                return $query;
            });
    }

    private static function of(Model $record): string
    {
        $from = $record->getAttribute('valid_from');
        $until = $record->getAttribute('valid_until');

        return match (true) {
            $until !== null && now()->greaterThanOrEqualTo($until) => 'expired',
            $from !== null && now()->lessThan($from) => 'waiting',
            default => 'active',
        };
    }
}
