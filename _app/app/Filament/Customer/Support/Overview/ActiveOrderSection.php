<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support\Overview;

use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/**
 * "Where is my order": the order on its way with its steps written out in full (a row on a wide screen, a list on a phone).
 */
final readonly class ActiveOrderSection
{
    /**
     * @param  array<string, mixed>|null  $order
     */
    public static function make(?array $order, string $storeUrl): Section
    {
        $section = Section::make(__('account_dashboard.active_order.title'));

        if ($order === null) {
            return $section->schema([
                Text::make(__('account_dashboard.active_order.empty'))->color('gray'),
                Actions::make([Action::make('startShopping')->label(__('customer.empty_actions.start_shopping'))->icon(Heroicon::OutlinedShoppingBag)->url($storeUrl)->button()]),
            ]);
        }

        return $section->extraAttributes(['data-active-order' => true])->schema([
            Flex::make([
                Text::make($order['number'])->weight(FontWeight::Medium),
                Text::make($order['placed_at'].' · '.$order['total'])->color('gray')->grow(false),
            ]),
            Grid::make(['default' => 1, 'md' => count($order['steps'])])
                ->extraAttributes(['class' => 'account-steps'])
                ->schema(array_map(self::step(...), $order['steps'])),
            Text::make(__('account_dashboard.active_order.status').': '.$order['status'])->weight(FontWeight::Medium),
            ...($order['tracking_number'] ? [Text::make(($order['carrier'] ?? __('account_dashboard.active_order.carrier')).': '.$order['tracking_number'])->copyable()] : []),
            Actions::make([Action::make('orderDetails')->label(__('account_dashboard.active_order.details'))->url($order['url'])->color('gray')->button()]),
        ]);
    }

    /**
     * @param  array{label: string, state: string}  $step
     */
    private static function step(array $step): Group
    {
        return Group::make([
            Icon::make(match ($step['state']) {
                'done' => Heroicon::OutlinedCheckCircle,
                'current' => Heroicon::OutlinedTruck,
                default => Heroicon::OutlinedClock,
            })->color(match ($step['state']) {
                'done' => 'success',
                'current' => 'primary',
                default => 'gray',
            }),
            Text::make($step['label'])->color($step['state'] === 'upcoming' ? 'gray' : null)->weight($step['state'] === 'current' ? FontWeight::SemiBold : null),
        ])->extraAttributes(['class' => 'account-step', 'data-state' => $step['state']] + ($step['state'] === 'current' ? ['aria-current' => 'step'] : []));
    }
}
