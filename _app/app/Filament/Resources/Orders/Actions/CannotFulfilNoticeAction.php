<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Exceptions\Orders\DeliveryNoticeException;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\User;
use App\Services\Orders\DeliveryNotices;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * The written notice that an order cannot be performed (docs/06-panels/blueprints/admin-order.md). A delayed delivery is not
 * sent from here: moving the promised day tells the customer (PlanningActions).
 */
final class CannotFulfilNoticeAction
{
    public static function make(ViewOrder $page): Action
    {
        return Action::make('notifyCannotFulfil')
            ->label(__('admin.orders.delivery_notice'))
            ->color('danger')
            ->visible(static fn (): bool => self::mayNotify($page))
            ->modalDescription(__('admin.orders.delivery_notice_help'))
            ->schema([
                Textarea::make('reason')->label(__('admin.orders.delivery_reason'))->helperText(__('admin.orders.delivery_reason_help'))->required()->maxLength(500),
            ])
            ->action(static function (array $data) use ($page): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayNotify($page), 403);

                try {
                    app(DeliveryNotices::class)->cannotBePerformed($page->orderModel(), (string) $data['reason'], $actor);
                } catch (DeliveryNoticeException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                $page->forgetOrder();
                Notification::make()->title(__('admin.orders.delivery_notice_sent'))->success()->send();
            });
    }

    private static function mayNotify(ViewOrder $page): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('change_order_status') && $user->can('view', $page->orderModel()) && DeliveryNotices::mayNotify($page->orderModel());
    }
}
