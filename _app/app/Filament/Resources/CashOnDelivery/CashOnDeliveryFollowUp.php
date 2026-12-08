<?php

declare(strict_types=1);

namespace App\Filament\Resources\CashOnDelivery;

use App\Enums\OrderStatus;
use App\Enums\OrderTransitionReason;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Orders\OrderCancellation;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * What happens while a cash on delivery order waits to be confirmed by phone: the calls that were tried, and giving up on it
 * (docs/06-panels/blueprints/admin-cash-on-delivery.md, I-03).
 */
final class CashOnDeliveryFollowUp
{
    private const string EVENT = 'cod_call_logged';

    private const array RESULTS = ['unreachable', 'call_back', 'declined'];

    public static function callCount(): Builder
    {
        return DB::table('activity_log')->selectRaw('count(*)')->where('event', self::EVENT)->where('subject_type', new Order()->getMorphClass())->whereColumn('activity_log.subject_id', 'orders.id');
    }

    /**
     * How many deliveries the order's account refused on other orders; the refusals sit one per order, so a plain count is exact.
     */
    public static function earlierRefusals(): Builder
    {
        return DB::table('cash_on_delivery_refusals')->selectRaw('count(*)')->whereColumn('cash_on_delivery_refusals.user_id', 'orders.user_id')->whereColumn('cash_on_delivery_refusals.order_id', '!=', 'orders.id');
    }

    public static function logCallAction(string $permission): Action
    {
        return Action::make('logCall')->label(__('order_ops.cod.log_call'))->color('gray')
            ->visible(static fn (Order $record): bool => $record->status === OrderStatus::PendingPayment && (bool) Auth::user()?->can($permission))
            ->schema([
                Select::make('result')->label(__('order_ops.cod.result'))->required()->options(static fn (): array => collect(self::RESULTS)->mapWithKeys(static fn (string $result): array => [$result => (string) __('order_ops.cod.results.'.$result)])->all()),
                Textarea::make('note')->label(__('admin.orders.note'))->maxLength(500),
            ])
            ->action(static function (Order $record, array $data) use ($permission): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can($permission) && $record->status === OrderStatus::PendingPayment, 403);
                $result = (string) $data['result'];
                $text = trim(__('order_ops.cod.call_note', ['result' => __('order_ops.cod.results.'.$result)]).' '.($data['note'] ?? ''));

                $record->notes()->create(['author_user_id' => $actor->id, 'visibility' => OrderNote::INTERNAL, 'body' => $text, 'created_at' => now()]);
                app(AuditLogger::class)->record('payment', self::EVENT, 'Cash on delivery confirmation call logged', ['order' => $record->public_id, 'result' => $result], $record, $actor);
                Notification::make()->success()->title(__('order_ops.cod.call_logged'))->send();
            });
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancelUnconfirmed')->label(__('order_ops.cod.cancel_unconfirmed'))->color('danger')->requiresConfirmation()
            ->visible(static fn (Order $record): bool => self::mayCancel($record))
            ->schema([Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)])
            ->action(static function (Order $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayCancel($record), 403);

                app(OrderCancellation::class)->cancel($record, $actor, OrderTransitionReason::AdminManual, (string) $data['note']);
                Notification::make()->success()->title(__('order_ops.actions.cancelled'))->send();
            });
    }

    private static function mayCancel(Order $record): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $record->status === OrderStatus::PendingPayment && app(OrderCancellation::class)->isPossibleFor($record, $actor);
    }
}
