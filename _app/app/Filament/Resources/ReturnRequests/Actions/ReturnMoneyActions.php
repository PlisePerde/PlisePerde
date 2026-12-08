<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Actions;

use App\Actions\Returns\CreateExchangeOrder;
use App\Enums\PaymentMethod;
use App\Enums\ReturnFileKind;
use App\Enums\ReturnReason;
use App\Exceptions\Checkout\LegalAcceptanceRequiredException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Returns\ReturnRequestException;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Schemas\OrderLineFields;
use App\Filament\Schemas\PayeeOverrideField;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Rules\ValidIban;
use App\Services\Audit\AuditLogger;
use App\Services\Returns\ExchangeExcessRefund;
use App\Services\Returns\RefundAccounts;
use App\Services\Returns\ReturnCardRefund;
use App\Services\Returns\ReturnFiles;
use App\Services\Returns\ReturnManualRefund;
use App\Services\Returns\ReturnRefundDeduction;
use App\Services\Returns\ReturnRefunds;
use App\Services\Returns\ReturnShares;
use App\Services\Returns\ReturnShippingTerms;
use App\Settings\SecuritySettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

/**
 * The money steps of a return: card refund, bank refund with its receipt, the audited reveal of a full IBAN, the exchange and
 * the unused exchange credit (docs/06-panels/blueprints/admin-return-request.md §6). `process_refund` guards every money step.
 */
final class ReturnMoneyActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::adjustRefund(), self::refundCard(), self::refundManual(), self::revealIban(), self::createExchange(), self::refundExchangeExcess(), self::refundExchangeExcessManual()];
    }

    /**
     * An agreed deduction from the refund (a service fee, a settled discount), written down with its reason (TD-229).
     */
    private static function adjustRefund(): Action
    {
        return Action::make('adjustRefund')
            ->label(__('returns_admin.adjust_refund'))
            ->visible(static fn (ReturnRequest $record): bool => self::mayRefund($record) && app(ReturnRefundDeduction::class)->isOpen($record->status))
            ->modalDescription(static fn (ReturnRequest $record): string => (string) __('returns_admin.adjust_refund_hint', ['ceiling' => ReturnAmounts::money($record->order_id, app(ReturnRefundDeduction::class)->ceiling($record->public_id))]))
            ->fillForm(static fn (ReturnRequest $record): array => ['deduction' => (int) $record->refund_deduction_minor, 'note' => $record->refund_deduction_note])
            ->schema([
                MinorUnitInput::make('deduction')->label(__('returns_admin.deduction'))->required(),
                Textarea::make('note')->label(__('returns_admin.deduction_note'))->maxLength(500),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::REFUND);
                ReturnActionGuard::run(static fn () => app(ReturnRefundDeduction::class)->set($record->public_id, (int) $data['deduction'], (string) ($data['note'] ?? ''), $actor));
            });
    }

    private static function refundCard(): Action
    {
        return Action::make('refundCard')
            ->label(__('admin_return_card.label'))
            ->requiresConfirmation()
            ->modalDescription(static fn (ReturnRequest $record): string => (string) __('small_hints.card_refund', ['amount' => ReturnAmounts::due($record)]))
            ->visible(static fn (ReturnRequest $record): bool => self::mayRefund($record) && app(ReturnCardRefund::class)->isOpen($record->public_id))
            ->schema(static fn (ReturnRequest $record): array => self::termsFields($record))
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::REFUND);
                ReturnActionGuard::run(static function () use ($record, $data, $actor): void {
                    self::decideTerms($record, $data, $actor);
                    app(ReturnCardRefund::class)->handle($record->public_id, $actor->id);
                });
            });
    }

    private static function refundManual(): Action
    {
        return Action::make('refundManual')
            ->label(__('admin.returns.actions.refund_manual'))
            ->visible(static fn (ReturnRequest $record): bool => self::mayRefund($record) && app(ReturnManualRefund::class)->isOpen($record->public_id))
            ->fillForm(static fn (ReturnRequest $record): array => ['payee_name' => $record->refund_account_name, 'iban' => app(RefundAccounts::class)->iban($record->id)])
            ->schema(static fn (ReturnRequest $record): array => [
                // Follows the outbound delivery switch below, so the sum on screen is the one that will be paid (C-005).
                Text::make(static fn (Get $get): string => (string) __('returns_admin.manual_amount', ['amount' => ReturnAmounts::due($record, is_bool($choice = $get('refund_outbound_shipping')) ? $choice : null)])),
                ...self::accountFields($record),
                self::bankReferenceField(),
                ...(app(ReturnManualRefund::class)->needsReason($record->public_id) ? [Textarea::make('reason')->label(__('returns_admin.fallback_reason'))->helperText(__('returns_admin.fallback_reason_help'))->required()->maxLength(500)] : []),
                ...self::termsFields($record),
                self::proofField(),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::REFUND);
                ReturnActionGuard::run(static function () use ($record, $data, $actor): void {
                    self::decideTerms($record, $data, $actor);
                    app(ReturnManualRefund::class)->record($record->public_id, (string) $data['iban'], (string) $data['payee_name'], array_values(array_map(strval(...), (array) $data['proof'])), $actor->id, $data['reason'] ?? null, (string) $data['bank_reference'], $data['payee_override_reason'] ?? null);
                });
            });
    }

    /**
     * The full IBAN is shown only to `process_refund`, one confirmed request at a time, and every look is audited (IAD-29).
     */
    private static function revealIban(): Action
    {
        return Action::make('revealIban')
            ->label(__('returns_admin.reveal_iban'))
            ->visible(static fn (ReturnRequest $record): bool => self::mayRefund($record) && $record->refund_account_iban !== null)
            ->requiresConfirmation()
            ->modalDescription(__('returns_admin.reveal_hint'))
            ->action(static function (ReturnRequest $record): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::REFUND);
                $iban = app(RefundAccounts::class)->iban($record->id);

                if ($iban === null) {
                    return;
                }

                app(AuditLogger::class)->record('payment', 'iban_viewed', 'Full refund IBAN viewed', ['return' => $record->public_id, 'iban_last4' => substr($iban, -4)], $record, $actor);
                Notification::make()->title((string) __('returns_admin.iban_value', ['iban' => trim(chunk_split($iban, 4, ' ')), 'holder' => (string) $record->refund_account_name]))->persistent()->info()->send();
            });
    }

    private static function createExchange(): Action
    {
        return Action::make('createExchange')
            ->label(__('admin_exchange.action'))
            ->visible(static fn (ReturnRequest $record): bool => $record->status === 'inspected' && ReturnActionGuard::may($record, ReturnActionGuard::DECIDE))
            ->schema([
                OrderLineFields::repeater(config()->integer('panel_limits.returns.max_replacement_lines')),
                Select::make('payment_method')->label(__('admin_exchange.payment_method'))->required()->options([
                    PaymentMethod::BankTransfer->value => __('admin_exchange.methods.bank_transfer'),
                    PaymentMethod::CashOnDelivery->value => __('admin_exchange.methods.cash_on_delivery'),
                ]),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE);

                try {
                    $result = app(CreateExchangeOrder::class)->handle($record->public_id, OrderLineFields::linesFrom((array) ($data['lines'] ?? [])), PaymentMethod::from((string) $data['payment_method']), $actor);
                } catch (ReturnRequestException|InvalidConfigurationException|LegalAcceptanceRequiredException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                $orderId = (int) DB::table('orders')->where('public_id', $result->orderPublicId)->value('id');
                Notification::make()->title((string) __('admin_exchange.created', ['payable' => ReturnAmounts::money($orderId, $result->payableMinor), 'excess' => ReturnAmounts::money($orderId, $result->excessMinor)]))->success()->send();
            });
    }

    private static function refundExchangeExcess(): Action
    {
        return Action::make('refundExchangeExcess')
            ->label(__('admin_export.refund_excess'))
            ->requiresConfirmation()
            ->visible(static fn (ReturnRequest $record): bool => $record->status === 'exchanged' && self::mayRefund($record) && app(ExchangeExcessRefund::class)->isOpen($record->public_id))
            ->action(static function (ReturnRequest $record): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::REFUND);
                ReturnActionGuard::run(static fn () => app(ExchangeExcessRefund::class)->handle($record->public_id, $actor->id), (string) __('admin_export.excess_refunded'));
            });
    }

    /**
     * The unused credit of an exchange whose order was not paid by card goes back by bank transfer (IAD-57).
     */
    private static function refundExchangeExcessManual(): Action
    {
        return Action::make('refundExchangeExcessManual')
            ->label(__('returns_admin.excess_manual'))
            ->visible(static fn (ReturnRequest $record): bool => $record->status === 'exchanged' && self::mayRefund($record) && app(RefundAccounts::class)->isNeeded($record->order_id) && app(ReturnRefunds::class)->pendingExchangeExcess($record->public_id) > 0)
            ->fillForm(static fn (ReturnRequest $record): array => ['payee_name' => $record->refund_account_name, 'iban' => app(RefundAccounts::class)->iban($record->id)])
            ->modalDescription(static fn (ReturnRequest $record): string => (string) __('returns_admin.manual_amount', ['amount' => ReturnAmounts::money($record->order_id, app(ReturnRefunds::class)->pendingExchangeExcess($record->public_id))]))
            ->schema(static fn (ReturnRequest $record): array => [...self::accountFields($record), self::bankReferenceField(), self::proofField()])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::REFUND);
                ReturnActionGuard::run(static fn () => app(ReturnManualRefund::class)->recordExchangeExcess($record->public_id, (string) $data['iban'], (string) $data['payee_name'], array_values(array_map(strval(...), (array) $data['proof'])), $actor->id, (string) $data['bank_reference'], $data['payee_override_reason'] ?? null), (string) __('admin_export.excess_refunded'));
            });
    }

    private static function mayRefund(ReturnRequest $record): bool
    {
        return ReturnActionGuard::may($record, ReturnActionGuard::REFUND);
    }

    /**
     * Holder and IBAN; a holder who is neither the recipient nor the billing name gets a warning (IAD-30).
     *
     * @return list<Component>
     */
    private static function accountFields(ReturnRequest $record): array
    {
        return [
            TextInput::make('payee_name')->label(__('admin.returns.payee'))->required()->maxLength(255)->live(onBlur: true),
            Text::make(__('returns_admin.payee_mismatch'))->color('danger')
                ->visible(static fn (Get $get): bool => self::holderIsNotBuyer($record->order_id, $get)),
            PayeeOverrideField::make($record->order_id),
            TextInput::make('iban')->label(__('admin.returns.iban'))->required()->maxLength(42)->rule(new ValidIban),
        ];
    }

    private static function holderIsNotBuyer(int $orderId, Get $get): bool
    {
        return trim((string) $get('payee_name')) !== '' && ! app(RefundAccounts::class)->matchesOrder($orderId, (string) $get('payee_name'));
    }

    /**
     * A withdrawal's outbound delivery refund is decided before money moves (IAD-47), recorded with its reason.
     *
     * @return list<Field>
     */
    private static function termsFields(ReturnRequest $record): array
    {
        // A withdrawal of every product pays the delivery cost back by default, so nothing is asked (ReturnShares).
        if ($record->reason_code !== ReturnReason::Withdrawal->value || $record->refund_outbound_shipping !== null || ! app(ReturnShippingTerms::class)->isOpen($record->status)
            || app(ReturnShares::class)->completesFullWithdrawal((object) $record->getAttributes())) {
            return [];
        }

        return [
            Toggle::make('refund_outbound_shipping')->label(__('returns_admin.refund_outbound'))->live(),
            Textarea::make('terms_note')->label(__('returns_admin.terms_note'))->required()->maxLength(500),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function decideTerms(ReturnRequest $record, array $data, User $actor): void
    {
        if (array_key_exists('terms_note', $data)) {
            app(ReturnShippingTerms::class)->set($record->public_id, (string) ($record->return_shipping_payer ?? 'customer'), (bool) ($data['refund_outbound_shipping'] ?? false), (string) $data['terms_note'], $actor);
        }
    }

    private static function bankReferenceField(): TextInput
    {
        return TextInput::make('bank_reference')->label(__('order_ops.refunds.bank_reference'))->required()->maxLength(128);
    }

    private static function proofField(): FileUpload
    {
        return FileUpload::make('proof')->label(__('returns_admin.proof'))->required()->disk('local')->directory('returns/tmp')->visibility('private')
            ->acceptedFileTypes(app(ReturnFiles::class)->acceptedMimes(ReturnFileKind::RefundProof))->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes())->multiple()->maxFiles(config()->integer('uploads.return_evidence_max_files'));
    }
}
