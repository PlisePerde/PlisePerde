<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\Promotion;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Promotions\PromotionResults;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Facades\Auth;
use stdClass;

/**
 * The orders a coupon or campaign was used on (BF-03, BE-04). Order numbers only, no buyer data; amounts need view_prices.
 */
final class PromotionResultActions
{
    public static function uses(): Action
    {
        return Action::make('uses')
            ->label(__('order_ops.campaign.uses'))
            ->color('gray')
            ->visible(static fn (Promotion $record): bool => (bool) Auth::user()?->can('view', $record))
            ->slideOver()
            ->modalSubmitAction(false)
            ->schema(static function (Promotion $record): array {
                $results = app(PromotionResults::class);
                $money = static fn (int $minor, string $currency): string => app(MoneyFormatter::class)->formatMinor($minor, $currency, app()->getLocale());
                $prices = (bool) Auth::user()?->can('view_prices');
                $totals = $results->totals($record->id);
                $rows = array_map(static function (stdClass $use) use ($money, $prices): array {
                    $order = Order::query()->where('public_id', $use->public_id)->first();

                    return [
                        'order' => (string) $use->order_number,
                        'url' => $order instanceof Order && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null,
                        'code' => (string) ($use->code_key ?? '—'),
                        'discount' => $prices ? $money((int) $use->discount_minor, (string) $use->currency_code) : '—',
                        'when' => app(ShopClock::class)->panelDateTime((string) $use->created_at),
                        'state' => (string) __($use->released_at === null ? 'order_ops.campaign.standing' : 'order_ops.campaign.released'),
                    ];
                }, $results->latest($record->id));
                $columns = ['order', 'code', 'discount', 'when', 'state'];

                return [
                    TextEntry::make('count')->label(__('order_ops.campaign.used_orders'))->state($totals['uses']),
                    TextEntry::make('total')->label(__('order_ops.campaign.total_discount'))->visible($prices)->placeholder('—')
                        ->state($totals['discounts'] === [] ? null : implode(' + ', array_map($money, $totals['discounts'], array_keys($totals['discounts'])))),
                    $rows === []
                        ? TextEntry::make('none')->hiddenLabel()->state(__('order_ops.material.none'))
                        : RepeatableEntry::make('rows')->hiddenLabel()->state($rows)
                            ->table(array_map(static fn (string $column): TableColumn => TableColumn::make(__('order_ops.campaign.columns.'.$column)), $columns))
                            ->schema(array_map(static fn (string $column): TextEntry => $column === 'order'
                                ? TextEntry::make($column)->url(static fn (TextEntry $component): ?string => data_get($component->getContainer()->getConstantState(), 'url'))
                                : TextEntry::make($column), $columns)),
                ];
            });
    }
}
