<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Actions;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Purchasing\PurchasingException;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Purchasing\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Cancels what a partly received order will not get any more and optionally orders it again (SAT-10).
 */
final class CancelRemainingAction
{
    public static function make(): Action
    {
        return Action::make('cancelRemaining')
            ->label(__('admin_operations.purchase.cancel_remaining'))
            ->color('danger')
            ->modalDescription(__('admin_operations.purchase.cancel_remaining_hint'))
            ->visible(static fn (PurchaseOrder $record): bool => $record->status === PurchaseOrderStatus::PartiallyReceived->value && (bool) Auth::user()?->can('create', PurchaseOrder::class))
            ->schema([
                Textarea::make('reason')->label(__('admin.orders.note'))->required()->maxLength(500),
                Toggle::make('reorder')->label(__('admin_operations.purchase.reorder'))->default(false),
            ])
            ->action(static function (PurchaseOrder $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('create', PurchaseOrder::class), 403);

                try {
                    app(PurchaseOrderService::class)->cancelRemaining($record->public_id, (string) $data['reason'], (bool) $data['reorder'], $actor->id);
                } catch (PurchasingException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                Notification::make()->title(__('admin_operations.purchase.remaining_cancelled'))->success()->send();
            });
    }
}
