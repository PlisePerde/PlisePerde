<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Actions;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Purchasing\PurchasingException;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Filament\Resources\PurchaseOrders\Schemas\OrderLineFields;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Services\Purchasing\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Corrects the lines and days of an order that has not left yet (admin-purchasing.md, AT-05).
 */
final class EditDraftAction
{
    public static function make(): Action
    {
        return Action::make('editDraft')
            ->label(__('order_ops.purchase.edit_draft'))
            ->visible(static fn (PurchaseOrder $record): bool => $record->status === PurchaseOrderStatus::Draft->value && (bool) Auth::user()?->can('update', $record))
            ->fillForm(static fn (PurchaseOrder $record): array => [
                'expected_date' => $record->getRawOriginal('expected_date'),
                'lines' => PurchaseOrderItem::query()->where('purchase_order_id', $record->id)->orderBy('line_no')->get()
                    ->map(static fn (PurchaseOrderItem $item): array => ['material_id' => $item->material_id, 'quantity' => $item->ordered_qty, 'expected_date' => $item->getRawOriginal('expected_date')])->all(),
            ])
            ->schema(static fn (PurchaseOrder $record): array => OrderLineFields::make($record->supplier_id))
            ->action(static function (PurchaseOrder $record, array $data, Action $action): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('update', $record), 403);
                $lines = OrderLineFields::read($data);

                try {
                    app(PurchaseOrderService::class)->updateDraft($record->public_id, $lines['quantities'], $lines['expected'], $lines['dates']);
                } catch (PurchasingException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->title(__('order_ops.purchase.draft_saved'))->success()->send();
                PurchaseOrderResource::warnAboutSupplierTerms($record->supplier_id, $lines['quantities']);
            });
    }
}
