<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Enums\OrderTransitionReason;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\User;
use App\Services\Orders\ManualOrderMoves;
use App\Services\Orders\OrderStatusTransitionService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

/**
 * A move made by hand: only the moves ManualOrderMoves offers to this person (SPR-05, SPR-11…SPR-17). Payment, packing,
 * shipping, delivery and cancellation have their own doors.
 */
final class ChangeStatusAction
{
    public static function make(ViewOrder $page): Action
    {
        $targets = static function () use ($page): array {
            $actor = OrderPageAction::actor();

            return ! $actor instanceof User || ! $actor->can('change_order_status') ? [] : app(ManualOrderMoves::class)->targets($page->orderModel(), $actor);
        };

        return Action::make('changeStatus')
            ->label(__('admin.orders.change_status'))
            ->visible(static fn (): bool => $targets() !== [])
            ->schema(static fn (): array => [
                Select::make('to')->label(__('admin.orders.new_status'))->required()
                    ->options(collect($targets())->mapWithKeys(static fn (OrderStatus $status): array => [$status->value => __('admin.orders.statuses.'.$status->value)])->all()),
                Select::make('reason')->label(__('admin.orders.reason'))->required()->default(OrderTransitionReason::AdminManual->value)
                    ->options(self::reasonOptions()),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (array $data) use ($page, $targets): void {
                $to = OrderStatus::from((string) $data['to']);
                $actor = OrderPageAction::authorize($page, in_array($to, $targets(), true));
                $reason = OrderTransitionReason::tryFrom((string) ($data['reason'] ?? ''));
                abort_unless($reason instanceof OrderTransitionReason && in_array($reason, OrderTransitionReason::adminChoices(), true), 422);

                OrderPageAction::run($page, static function ($order) use ($to, $reason, $actor, $data): string {
                    app(OrderStatusTransitionService::class)->transition($order, $to, $reason->value, 'admin', $actor->id, (string) $data['note']);

                    return (string) __('admin.orders.status_changed');
                });
            });
    }

    /**
     * @return array<string, string>
     */
    public static function reasonOptions(): array
    {
        return collect(OrderTransitionReason::adminChoices())->mapWithKeys(static fn (OrderTransitionReason $reason): array => [$reason->value => (string) __('admin.orders.reasons.'.$reason->value)])->all();
    }
}
