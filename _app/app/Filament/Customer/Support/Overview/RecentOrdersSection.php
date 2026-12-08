<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support\Overview;

use App\Filament\Customer\Pages\Orders;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;

/**
 * The last orders, one ruled row each: number and date, status and total, "view".
 */
final readonly class RecentOrdersSection
{
    /**
     * @param  list<array{number: string, date: string, status: string, total: string, url: string}>  $orders
     */
    public static function make(array $orders): Section
    {
        $section = Section::make(__('account_dashboard.recent_orders.title'));

        if ($orders === []) {
            return $section->schema([Text::make(__('customer.orders.empty'))->color('gray')]);
        }

        return $section->extraAttributes(['data-recent-orders' => true])->schema([
            Group::make(array_map(static fn (array $order): Group => Group::make([
                Group::make([Text::make($order['number'])->weight(FontWeight::Medium), Text::make($order['date'])->color('gray')]),
                Group::make([Text::make($order['status'])->badge()->color('gray'), Text::make($order['total'])]),
                Actions::make([Action::make('order_'.$order['number'])->label(__('customer.orders.view'))->url($order['url'])->color('gray')->button()]),
            ])->extraAttributes(['class' => 'account-order']), $orders))->extraAttributes(['class' => 'account-orders']),
            Actions::make([Action::make('allOrders')->label(__('account_dashboard.recent_orders.all'))->url(Orders::getUrl())->link()]),
        ]);
    }
}
