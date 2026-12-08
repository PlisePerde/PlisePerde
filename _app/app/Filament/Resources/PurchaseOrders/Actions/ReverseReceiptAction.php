<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Actions;

use App\Exceptions\Purchasing\PurchasingException;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Purchasing\GoodsReceiptService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Reverses a wrong goods receipt with opposite movements (SAT-21); it needs the stock-correction right.
 */
final class ReverseReceiptAction
{
    public static function make(): Action
    {
        return Action::make('reverseReceipt')
            ->label(__('admin_operations.receipt.reverse'))
            ->color('danger')
            ->modalDescription(__('admin_operations.receipt.reverse_hint'))
            ->visible(static fn (PurchaseOrder $record): bool => self::allowed($record) && self::receipts($record) !== [])
            ->schema([
                Select::make('receipt')->label(__('admin_operations.receipt.receipt'))->required()->options(static fn (PurchaseOrder $record): array => self::receipts($record)),
                Textarea::make('reason')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (PurchaseOrder $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::allowed($record) && array_key_exists((string) $data['receipt'], self::receipts($record)), 403);

                try {
                    app(GoodsReceiptService::class)->reverse((string) $data['receipt'], (string) $data['reason'], $actor->id);
                } catch (PurchasingException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                Notification::make()->title(__('admin_operations.receipt.reversed'))->success()->send();
            });
    }

    private static function allowed(PurchaseOrder $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('adjust_stock') && $user->can('update', $record);
    }

    /**
     * @return array<string, string> receipt public id => label
     */
    private static function receipts(PurchaseOrder $record): array
    {
        return DB::table('goods_receipts as r')->whereNull('r.reversed_at')
            ->whereExists(static fn ($lines) => $lines->selectRaw('1')->from('goods_receipt_items')->whereColumn('goods_receipt_items.goods_receipt_id', 'r.id')->where('goods_receipt_items.purchase_order_id', $record->id))
            ->orderByDesc('r.id')->get(['r.public_id', 'r.received_at', 'r.delivery_note_number'])
            ->mapWithKeys(static fn (stdClass $receipt): array => [(string) $receipt->public_id => CarbonImmutable::parse((string) $receipt->received_at)->setTimezone(config()->string('regional.timezone'))->format(config()->string('regional.date_time_format')).($receipt->delivery_note_number === null ? '' : ' · '.$receipt->delivery_note_number)])->all();
    }
}
