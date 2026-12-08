<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderTransitionReason;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use App\Services\Localization\MinorUnits;
use App\Services\Localization\MoneyFormatter;
use App\Services\Orders\CustomerOrderCancellation;
use App\Services\Orders\OrderCancellation;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * The approved cancellation (SPR-21, SPR-24) and the customer's cancellation request: staff record one that came by WhatsApp or
 * phone and decide it (SPR-19). Approving a request is the same cancellation with its own reason.
 */
final class CancellationActions
{
    /**
     * @return list<Action>
     */
    public static function make(ViewOrder $page): array
    {
        return [self::cancel($page), self::record($page), self::approve($page), self::reject($page)];
    }

    private static function mayCancel(Order $order): bool
    {
        $actor = OrderPageAction::actor();

        return $actor instanceof User && app(OrderCancellation::class)->isPossibleFor($order, $actor);
    }

    private static function waitingRequest(Order $order): bool
    {
        return OrderCancellationRequest::query()->where('order_id', $order->id)->whereNull('decision')->exists();
    }

    private static function cancel(ViewOrder $page): Action
    {
        return Action::make('cancelOrder')
            ->label(__('order_ops.actions.cancel'))
            ->color('danger')
            ->modalDescription(__('order_ops.actions.cancel_help'))
            ->visible(static fn (): bool => self::mayCancel($page->orderModel()))
            ->schema(static fn (): array => [
                Select::make('reason')->label(__('admin.orders.reason'))->required()->options(ChangeStatusAction::reasonOptions()),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
                ...self::refundFields($page),
            ])
            ->action(static function (array $data) use ($page): void {
                $reason = OrderTransitionReason::tryFrom((string) ($data['reason'] ?? ''));
                abort_unless($reason instanceof OrderTransitionReason && in_array($reason, OrderTransitionReason::adminChoices(), true), 422);
                self::runCancel($page, $reason, $data, static fn (Order $order): bool => self::mayCancel($order));
            });
    }

    private static function approve(ViewOrder $page): Action
    {
        $possible = static fn (Order $order): bool => self::mayCancel($order) && self::waitingRequest($order);

        return Action::make('approveCancellationRequest')
            ->label(__('order_ops.actions.approve_request'))
            ->color('danger')
            ->modalDescription(__('order_ops.actions.cancel_help'))
            ->visible(static fn (): bool => $possible($page->orderModel()))
            ->schema(static fn (): array => [
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
                ...self::refundFields($page),
            ])
            ->action(static fn (array $data) => self::runCancel($page, OrderTransitionReason::CustomerRequestApproved, $data, $possible));
    }

    private static function reject(ViewOrder $page): Action
    {
        $possible = static fn (Order $order): bool => OrderPageAction::allows('cancel_order') && self::waitingRequest($order);

        return Action::make('rejectCancellationRequest')
            ->label(__('order_ops.actions.reject_request'))
            ->visible(static fn (): bool => $possible($page->orderModel()))
            ->schema([Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)])
            ->action(static function (array $data) use ($page, $possible): void {
                $actor = OrderPageAction::authorize($page, $possible($page->orderModel()));
                OrderPageAction::run($page, static fn (Order $order): string => (string) __(app(CustomerOrderCancellation::class)->reject($order, $actor, (string) $data['note']) ? 'order_ops.actions.request_rejected' : 'order_ops.actions.refused'));
            });
    }

    private static function record(ViewOrder $page): Action
    {
        $possible = static fn (Order $order): bool => OrderPageAction::allows('change_order_status') && OrderPageAction::allows('cancel_order')
            && app(CustomerOrderCancellation::class)->action($order) === CustomerOrderCancellation::ACTION_REQUEST;

        return Action::make('recordCancellationRequest')
            ->label(__('order_ops.actions.record_request'))
            ->visible(static fn (): bool => $possible($page->orderModel()))
            ->schema([
                Select::make('channel')->label(__('order_ops.actions.channel'))->required()
                    ->options(collect(OrderCancellationRequest::STAFF_CHANNELS)->mapWithKeys(static fn (string $channel): array => [$channel => __('admin.orders.cancellation_channels.'.$channel)])->all()),
                Textarea::make('reason')->label(__('order_ops.actions.request_reason'))->required()->maxLength(500),
            ])
            ->action(static function (array $data) use ($page, $possible): void {
                $actor = OrderPageAction::authorize($page, $possible($page->orderModel()));
                OrderPageAction::run($page, static fn (Order $order): string => (string) __(app(CustomerOrderCancellation::class)->recordByStaff($order, (string) $data['channel'], (string) $data['reason'], $actor) ? 'order_ops.actions.request_recorded' : 'order_ops.actions.request_refused'));
            });
    }

    /**
     * Once production started the system computes no refund; the person enters it (SPR-24).
     *
     * @return list<TextInput>
     */
    private static function refundFields(ViewOrder $page): array
    {
        $order = $page->orderModel();
        $plan = app(OrderCancellation::class)->refundPlan($order);

        if (! $plan['entered_by_staff']) {
            return [];
        }

        $available = $plan['available_minor'];

        return [
            TextInput::make('refund_amount')->label(__('order_ops.actions.refund_amount'))->required()->suffix($order->currency_code)
                ->helperText(__('order_ops.actions.refund_amount_help', ['amount' => app(MoneyFormatter::class)->formatMinor($available, $order->currency_code, app()->getLocale())]))
                ->rule('regex:/^\d{1,12}([.,]\d{1,2})?$/')
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($available): void {
                    if (MinorUnits::parse((string) $value) > $available) {
                        $fail((string) __('failures.refund.amount_out_of_range'));
                    }
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  callable(Order): bool  $possible
     */
    private static function runCancel(ViewOrder $page, OrderTransitionReason $reason, array $data, callable $possible): void
    {
        $actor = OrderPageAction::authorize($page, $possible($page->orderModel()));
        $refund = isset($data['refund_amount']) ? MinorUnits::parse((string) $data['refund_amount']) : null;

        OrderPageAction::run($page, static function (Order $order) use ($actor, $reason, $data, $refund): string {
            app(OrderCancellation::class)->cancel($order, $actor, $reason, (string) $data['note'], $refund);

            return (string) __('order_ops.actions.cancelled');
        });
    }
}
