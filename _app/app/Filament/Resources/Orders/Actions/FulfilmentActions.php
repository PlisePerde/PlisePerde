<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Services\Orders\OrderPacking;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Getting the goods out on the order page: packing with package sizes (`quality_check → packed`, SPR-12) and a shipment per
 * parcel (SPR-13, CreateShipmentAction). The promised date and the recipe are PlanningActions.
 */
final class FulfilmentActions
{
    /** Who may handle parcels (roles-permissions.md); accounting holds `change_order_status` but never touches goods. */
    public const array HANDLING_ROLES = [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::Sales, StaffRole::Workshop];

    private const array PLANNING_ROLES = [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::Sales];

    /**
     * @return list<Action>
     */
    public static function make(ViewOrder $page): array
    {
        return [self::pack($page), CreateShipmentAction::make($page)];
    }

    private static function pack(ViewOrder $page): Action
    {
        $possible = static fn (Order $order): bool => OrderPageAction::allows('change_order_status')
            && OrderPageAction::hasRole($order->status === OrderStatus::Placed ? self::PLANNING_ROLES : self::HANDLING_ROLES)
            && app(OrderPacking::class)->isPossible($order);

        return Action::make('markPacked')
            ->label(__('order_ops.actions.pack'))
            ->visible(static fn (): bool => $possible($page->orderModel()))
            ->schema([
                Repeater::make('packages')->label(__('order_ops.actions.packages'))->required()->minItems(1)->defaultItems(1)->columns(['default' => 1, 'md' => 2])
                    ->addActionLabel(__('order_ops.actions.add_package'))
                    ->schema([
                        self::dimension('length_mm'), self::dimension('width_mm'), self::dimension('height_mm'), self::dimension('weight_g'),
                    ]),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (array $data) use ($page, $possible): void {
                $actor = OrderPageAction::authorize($page, $possible($page->orderModel()));
                $packages = array_values(array_map(static fn (array $package): array => [
                    'length_mm' => (int) $package['length_mm'], 'width_mm' => (int) $package['width_mm'],
                    'height_mm' => (int) $package['height_mm'], 'weight_g' => (int) $package['weight_g'],
                ], (array) $data['packages']));

                OrderPageAction::run($page, static function (Order $order) use ($packages, $data, $actor): string {
                    app(OrderPacking::class)->pack($order, $packages, (string) $data['note'], $actor);

                    return (string) __('order_ops.actions.packed');
                });
            });
    }

    private static function dimension(string $name): TextInput
    {
        return TextInput::make($name)->label(__('order_ops.actions.'.$name))->required()->integer()->minValue(1)->maxValue(10_000_000);
    }
}
