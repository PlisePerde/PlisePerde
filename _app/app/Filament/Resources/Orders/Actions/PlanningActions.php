<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Exceptions\Production\ProductionJobException;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\User;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Localization\ShopClock;
use App\Services\Production\PromisedDateRevision;
use App\Services\Production\RecipeRecalculation;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;

/**
 * Moving the promised delivery date (URT-29, SPR-32) and recalculating a line with today's recipe (URT-07) on the order page.
 * Every action re-checks its permission inside (docs/06-panels/blueprints/admin-inventory-production-shipping.md).
 */
final class PlanningActions
{
    /**
     * @return list<Action>
     */
    public static function make(ViewOrder $page): array
    {
        $order = static fn (): Order => $page->orderModel();

        return [self::deliveryDate($order, static fn () => $page->forgetOrder()), self::recalculate($order)];
    }

    /**
     * @param  Closure(): Order  $order
     * @param  Closure(): void  $changed
     */
    private static function deliveryDate(Closure $order, Closure $changed): Action
    {
        return Action::make('changeDeliveryDate')
            ->label(__('admin_operations.order.delivery_date'))
            ->color('gray')
            ->visible(static fn (): bool => self::mayRevisePlan($order()) && app(PromisedDateRevision::class)->isOpen($order()->status))
            ->schema([
                DatePicker::make('date')->label(__('admin_operations.order.new_date'))->required()->minDate(static fn (): string => app(ShopClock::class)->today()),
                Textarea::make('reason')->label(__('admin.orders.delivery_reason'))->helperText(__('admin_operations.order.delivery_reason_help'))->required()->maxLength(500),
                // A delay must reach the customer in writing (MSF-28), so telling them is the default.
                Toggle::make('notify')->label(__('admin_operations.order.notify_customer'))->default(true),
            ])
            ->action(static function (array $data) use ($order, $changed): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayRevisePlan($order()), 403);

                try {
                    app(PromisedDateRevision::class)->change($order()->id, CarbonImmutable::parse(substr((string) $data['date'], 0, 10)), (string) $data['reason'], (bool) $data['notify'], $actor->id);
                } catch (ProductionJobException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                $changed();
                Notification::make()->title(__('admin_operations.order.date_changed'))->success()->send();
            });
    }

    /**
     * @param  Closure(): Order  $order
     */
    private static function recalculate(Closure $order): Action
    {
        return Action::make('recalculateRecipe')
            ->label(__('admin_operations.order.recalculate'))
            ->color('warning')
            ->visible(static fn (): bool => self::mayRevisePlan($order()) && app(RecipeRecalculation::class)->eligibleLines($order()->id) !== [])
            ->schema([
                Select::make('item_id')->label(__('admin.orders.product'))->required()->live()->options(static fn (): array => app(RecipeRecalculation::class)->eligibleLines($order()->id)),
                TextEntry::make('difference')->label(__('admin_operations.order.difference'))->listWithLineBreaks()
                    ->state(static fn (Get $get): array => self::difference($order(), (int) $get('item_id'))),
                Toggle::make('confirmed')->label(__('admin_operations.order.confirm_difference'))->accepted(),
            ])
            ->action(static function (array $data) use ($order): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayRevisePlan($order()) && array_key_exists((int) $data['item_id'], app(RecipeRecalculation::class)->eligibleLines($order()->id)), 403);

                try {
                    app(RecipeRecalculation::class)->apply((int) $data['item_id'], $actor->id);
                } catch (ProductionJobException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                Notification::make()->title(__('admin_operations.order.recalculated'))->success()->send();
            });
    }

    /**
     * @return list<string> one line per material: code, old and new quantity
     */
    private static function difference(Order $order, int $itemId): array
    {
        if (! array_key_exists($itemId, app(RecipeRecalculation::class)->eligibleLines($order->id))) {
            return [];
        }

        try {
            $preview = app(RecipeRecalculation::class)->preview($itemId);
        } catch (ProductionJobException $exception) {
            return [$exception->userMessage()];
        }

        return array_values(array_map(static fn (array $change): string => $change['code'].': '.MaterialQuantity::format($change['old'], $change['unit']).' → '.MaterialQuantity::format($change['new'], $change['unit']), $preview['changes']));
    }

    private static function mayChangeStatus(Order $order): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('change_order_status') && $user->can('view', $order);
    }

    /**
     * Moving the promised day (and telling the customer) and recalculating a paid line are the production manager's calls
     * (URT-07, URT-29, production.md edge cases); the workshop only moves an order up to "packed" (roles-permissions.md).
     */
    private static function mayRevisePlan(Order $order): bool
    {
        return self::mayChangeStatus($order) && (bool) Auth::user()?->can('manage_production_plan');
    }
}
