<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Days picked in a filter are the shop's days; stored times are UTC. The chosen days become a UTC range, which also uses
 * the index of the column.
 */
final class ShopDayRange
{
    /**
     * @param  Builder<Model>  $query
     * @param  literal-string  $column
     * @return Builder<Model>
     */
    public static function apply(Builder $query, string $column, mixed $from, mixed $until): Builder
    {
        $timezone = app(GeneralSettings::class)->timezone;
        $day = static fn (string $date): CarbonImmutable => CarbonImmutable::parse(substr($date, 0, 10), $timezone);

        if (is_string($from) && $from !== '') {
            $query->getQuery()->where($column, '>=', $day($from)->startOfDay()->utc());
        }

        if (is_string($until) && $until !== '') {
            $query->getQuery()->where($column, '<=', $day($until)->endOfDay()->utc());
        }

        return $query;
    }

    /**
     * The first and last UTC moment of the shop days `$from` to `$to` (both days included).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function bounds(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = app(GeneralSettings::class)->timezone;

        return [
            CarbonImmutable::parse($from->toDateString(), $timezone)->startOfDay()->utc(),
            CarbonImmutable::parse($to->toDateString(), $timezone)->endOfDay()->utc(),
        ];
    }
}
