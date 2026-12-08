<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Enums\PromotionDisplayStatus;
use App\Filament\Schemas\EnumOptions;
use App\Models\Promotion;
use App\Models\User;
use App\Services\Localization\MoneyFormatter;
use App\Services\Promotions\PromotionStatusSwitch;
use App\Services\Promotions\PromotionSummary;
use App\Services\Regions\BaseCurrency;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Table parts the coupon and the campaign lists share (they read the same promotion table), so neither resource calls the other.
 */
final class PromotionTable
{
    private const array TYPES = ['percent', 'fixed_amount', 'free_shipping', 'buy_x_get_y'];

    public static function discountLabel(Promotion $promotion): string
    {
        $formatter = app(MoneyFormatter::class);
        $locale = app()->getLocale();

        return match (true) {
            $promotion->discount_type === 'free_shipping' => (string) __('promotions.free_shipping'),
            $promotion->discount_type === 'buy_x_get_y' => ($promotion->buy_quantity ?? 0).' + '.($promotion->get_quantity ?? 0),
            $promotion->is_tiered => (string) __('promotions.tiered'),
            $promotion->discount_type === 'percent' => $formatter->percent($promotion->discount_bp ?? 0, $locale),
            default => $formatter->formatMinor($promotion->fixed_amount_minor ?? 0, app(BaseCurrency::class)->code(), $locale),
        };
    }

    public static function typeColumn(): TextColumn
    {
        return TextColumn::make('discount_type')->label(__('admin.coupons.type'))
            ->formatStateUsing(static fn (string $state, Promotion $record): string => self::discountLabel($record))
            ->icon(static fn (string $state): Heroicon => match ($state) {
                'free_shipping' => Heroicon::OutlinedTruck,
                'buy_x_get_y' => Heroicon::OutlinedGift,
                'fixed_amount' => Heroicon::OutlinedBanknotes,
                default => Heroicon::OutlinedReceiptPercent,
            });
    }

    public static function statusColumn(): TextColumn
    {
        return TextColumn::make('display_status')->label(__('admin_common.status'))->badge()
            ->state(static fn (Promotion $record): PromotionDisplayStatus => PromotionDisplayStatus::of($record));
    }

    public static function statusFilter(): SelectFilter
    {
        return SelectFilter::make('display_status')->label(__('admin_common.status'))->options(EnumOptions::for(PromotionDisplayStatus::class))
            ->query(static function (Builder $query, array $data): Builder {
                $status = PromotionDisplayStatus::tryFrom((string) ($data['value'] ?? ''));

                /** @var Builder<Promotion> $query */
                return $status instanceof PromotionDisplayStatus ? $status->constrain($query) : $query;
            });
    }

    public static function typeFilter(): SelectFilter
    {
        return SelectFilter::make('discount_type')->label(__('admin.coupons.type'))
            ->options(array_combine(self::TYPES, array_map(static fn (string $type): string => (string) __('campaigns.types.'.$type), self::TYPES)));
    }

    /**
     * Campaigns whose window touches the chosen days.
     */
    public static function dateFilter(): Filter
    {
        return Filter::make('window')->schema([
            DatePicker::make('from')->label(__('campaigns.filter_from')),
            DatePicker::make('until')->label(__('campaigns.filter_until')),
        ])->query(static fn (Builder $query, array $data): Builder => $query
            ->when($data['from'] ?? null, static fn (Builder $inner, string $from): Builder => $inner->where(static fn (Builder $ends) => $ends->whereNull('ends_at')->orWhereDate('ends_at', '>=', $from)))
            ->when($data['until'] ?? null, static fn (Builder $inner, string $until): Builder => $inner->where(static fn (Builder $starts) => $starts->whereNull('starts_at')->orWhereDate('starts_at', '<=', $until))));
    }

    public static function toggleAction(): Action
    {
        return Action::make('toggle')
            ->label(static fn (Promotion $record): string => (string) __(app(PromotionStatusSwitch::class)->isRunning($record) ? 'admin.coupons.pause' : 'admin.coupons.activate'))
            ->visible(static function (Promotion $record): bool {
                $user = Auth::user();

                return $user instanceof User && app(PromotionStatusSwitch::class)->maySwitch($record) && $user->can('update', $record);
            })
            // One click would put a discount on the whole shop or take it away, so the window says exactly what changes.
            ->requiresConfirmation()
            ->modalDescription(static fn (Promotion $record): string => implode(' · ', app(PromotionSummary::class)->lines($record, app(PromotionStatusSwitch::class)->isRunning($record))))
            ->action(static function (Promotion $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('update', $record), 403);

                app(PromotionStatusSwitch::class)->toggle($record, $actor);
            });
    }
}
