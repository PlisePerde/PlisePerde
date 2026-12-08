<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockMovements;

use App\Filament\Support\RelatedSearch;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Date, material and lot filters of the ledger; days are shop days (AY-03).
 */
final class MovementFilters
{
    private const int SEARCH_ROWS = 50;

    /**
     * @return list<Filter|SelectFilter>
     */
    public static function make(): array
    {
        return [
            SelectFilter::make('material')->label(__('admin.materials.code'))->attribute('material_id')->searchable()
                ->getSearchResultsUsing(static fn (string $search): array => self::materials($search))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => self::materials('', is_numeric($value) ? (int) $value : 0)[(int) $value] ?? null)
                ->options(static fn (): array => self::materials('')),
            Filter::make('period')->schema([DatePicker::make('from')->label(__('order_ops.stock.from')), DatePicker::make('until')->label(__('order_ops.stock.until'))])
                ->query(static function (Builder $query, array $data): Builder {
                    [$from, $before] = self::bounds($data);

                    return $query->when($from !== null, static fn (Builder $rows): Builder => $rows->tap(static fn (Builder $r) => $r->getQuery()->where('occurred_at', '>=', $from)))
                        ->when($before !== null, static fn (Builder $rows): Builder => $rows->tap(static fn (Builder $r) => $r->getQuery()->where('occurred_at', '<', $before)));
                }),
            Filter::make('lot')->schema([TextInput::make('code')->label(__('stock_origin.lot'))->maxLength(64)])
                ->query(static fn (Builder $query, array $data): Builder => $query->when(filled($data['code'] ?? null), static fn (Builder $rows): Builder => RelatedSearch::apply($rows, 'material_lot_id', 'material_lots', 'lot_code', (string) $data['code']))),
        ];
    }

    /**
     * The chosen shop days as UTC moments: from the start of the first, up to the start of the day after the last.
     *
     * @param  array<array-key, mixed>  $data
     * @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null}
     */
    public static function bounds(array $data): array
    {
        $timezone = app(GeneralSettings::class)->timezone;
        $day = static fn (mixed $value): ?CarbonImmutable => is_string($value) && $value !== '' ? CarbonImmutable::parse(substr($value, 0, 10), $timezone) : null;

        return [$day($data['from'] ?? null)?->utc(), $day($data['until'] ?? null)?->addDay()->utc()];
    }

    /**
     * @return array<int, string>
     */
    private static function materials(string $search, ?int $only = null): array
    {
        return DB::table('materials')
            ->when($only !== null, static fn ($query) => $query->where('id', $only))
            ->when($search !== '', static fn ($query) => $query->where(static fn ($match) => $match->whereRaw("code_key like ? escape '!'", [RelatedSearch::pattern($search)])->orWhereRaw("name like ? escape '!'", [RelatedSearch::pattern($search)])))
            ->orderBy('code_key')->limit(self::SEARCH_ROWS)->get(['id', 'code_key', 'name'])
            ->mapWithKeys(static fn (stdClass $row): array => [(int) $row->id => $row->code_key.' · '.$row->name])->all();
    }
}
