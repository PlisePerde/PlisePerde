<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Schemas\PayeeOverrideField;
use App\Models\Order;
use App\Rules\ValidIban;
use App\Services\Inventory\SalvageIntake;
use App\Services\Localization\MoneyFormatter;
use App\Services\Payments\CancellationRefunds;
use App\Services\Returns\IbanValidator;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use stdClass;

/**
 * What follows a decision that moves money or material: sending the promised cancellation or overpayment refund (ODM-32, ODM-46,
 * ROL-07) and taking back material the workshop can use again after a cancellation (SPR-23).
 */
final class AfterSalesActions
{
    /**
     * @return list<Action>
     */
    public static function make(ViewOrder $page): array
    {
        return [self::sendRefund($page), self::salvage($page)];
    }

    /**
     * @return array<int, stdClass> operation id => intent
     */
    private static function intents(Order $order): array
    {
        return app(CancellationRefunds::class)->pending($order->id)->keyBy('id')->all();
    }

    private static function needsBankDetails(ViewOrder $page, mixed $intentId): bool
    {
        return (bool) (self::intents($page->orderModel())[(int) $intentId]->needs_bank_details ?? false);
    }

    private static function sendRefund(ViewOrder $page): Action
    {
        $possible = static fn (Order $order): bool => OrderPageAction::allows('process_refund') && self::intents($order) !== [];

        return Action::make('sendCancellationRefund')
            ->label(__('order_ops.actions.send_refund'))
            ->visible(static fn (): bool => $possible($page->orderModel()))
            ->schema(static function () use ($page): array {
                $order = $page->orderModel();
                $options = array_map(static fn (stdClass $intent): string => (string) __('order_ops.actions.intent_option', [
                    'amount' => app(MoneyFormatter::class)->formatMinor((int) $intent->amount_minor, $order->currency_code, app()->getLocale()),
                    'provider' => __('order_ops.providers.'.$intent->provider),
                ]), self::intents($order));
                $bank = static fn (Get $get): bool => self::needsBankDetails($page, $get('intent'));

                return [
                    Select::make('intent')->label(__('order_ops.actions.intent'))->required()->live()->options($options)->default(array_key_first($options)),
                    TextInput::make('payee_name')->label(__('order_ops.actions.payee'))->maxLength(255)->visible($bank)->required($bank)->live(onBlur: true),
                    PayeeOverrideField::make($order->id),
                    TextInput::make('iban')->label(__('order_ops.actions.iban'))->maxLength(42)->rule(new ValidIban)->visible($bank)->required($bank),
                    TextInput::make('bank_reference')->label(__('order_ops.refunds.bank_reference'))->maxLength(128)->visible($bank)->required($bank),
                ];
            })
            ->action(static function (array $data) use ($page, $possible): void {
                $actor = OrderPageAction::authorize($page, $possible($page->orderModel()));
                $intentId = (int) $data['intent'];
                $intent = self::intents($page->orderModel())[$intentId] ?? null;
                abort_unless($intent instanceof stdClass, 403);

                OrderPageAction::run($page, static function () use ($intent, $intentId, $data, $actor): string {
                    $refunds = app(CancellationRefunds::class);

                    if ($intent->needs_bank_details) {
                        $refunds->completeManually($intentId, app(IbanValidator::class)->normalize((string) $data['iban']), (string) $data['payee_name'], (string) $data['bank_reference'], $actor, isset($data['payee_override_reason']) ? (string) $data['payee_override_reason'] : null);

                        return (string) __('order_ops.actions.refund_recorded');
                    }

                    return (string) __('order_ops.actions.refund_sent', ['status' => __('order_ops.actions.refund_statuses.'.$refunds->send($intentId, $actor))]);
                });
            });
    }

    private static function salvage(ViewOrder $page): Action
    {
        $possible = static fn (Order $order): bool => OrderPageAction::allows('adjust_stock') && app(SalvageIntake::class)->isPossible($order);

        return Action::make('acceptSalvage')
            ->label(__('order_ops.actions.salvage'))
            ->visible(static fn (): bool => $possible($page->orderModel()))
            ->schema(static fn (): array => [
                Select::make('material')->label(__('order_ops.actions.salvage_material'))->required()
                    ->options(array_map(static fn (array $candidate): string => $candidate['label'], app(SalvageIntake::class)->candidates($page->orderModel()->id))),
                TextInput::make('quantity')->label(__('order_ops.actions.salvage_quantity'))->required()->integer()->minValue(1),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (array $data) use ($page, $possible): void {
                $actor = OrderPageAction::authorize($page, $possible($page->orderModel()));

                OrderPageAction::run($page, static function (Order $order) use ($data, $actor): string {
                    app(SalvageIntake::class)->accept($order, (string) $data['material'], (int) $data['quantity'], (string) $data['note'], $actor);

                    return (string) __('order_ops.actions.salvage_accepted');
                });
            });
    }
}
