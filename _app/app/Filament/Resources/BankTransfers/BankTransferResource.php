<?php

declare(strict_types=1);

namespace App\Filament\Resources\BankTransfers;

use App\Enums\BankTransferStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\BankTransfers\Pages\ListBankTransfers;
use App\Filament\Resources\BankTransfers\Pages\ViewBankTransfer;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\BankTransferPayment;
use App\Models\BankTransferReceipt;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Automations\BankTransferReminderAutomation;
use App\Services\Localization\MinorUnits;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Payments\BankTransferPayer;
use App\Services\Payments\BankTransferPayments;
use App\Services\Payments\ReceiptViewer;
use App\Services\Payments\ReusedReceipts;
use App\Services\Payments\TransferReviewDeadline;
use App\Services\Regions\BaseCurrency;
use App\Settings\PaymentSettings;
use App\ValueObjects\Money;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Bank transfer control: approve or reject with a note (docs/06-panels/blueprints/admin-bank-transfer.md).
 */
final class BankTransferResource extends Resource
{
    #[\Override]
    protected static ?string $model = BankTransferPayment::class;

    #[\Override]
    protected static ?string $slug = 'bank-transfer';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    /**
     * Pending transfers waiting for a decision (the review queue the navigation badge counts).
     */
    public static function getNavigationBadge(): ?string
    {
        $pending = BankTransferPayment::query()->where('status', BankTransferStatus::TransferReceived->value)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.order_number')->label(__('admin.orders.number'))->searchable()
                    ->url(static fn (BankTransferPayment $record): ?string => self::orderUrl($record)),
                TextColumn::make('payer')->label(__('bank_transfer_infolist.payer'))
                    ->state(static fn (BankTransferPayment $record): ?string => self::payerName($record))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereIn('bank_transfer_payments.order_id', BankTransferPayer::orderIdsMatching($search)))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))
                    ->wrap(),
                TextColumn::make('amount_minor')->label(__('admin.orders.total'))
                    ->state(static fn (BankTransferPayment $record): string => app(MoneyFormatter::class)->formatMinor($record->amount_minor, $record->currency_code, app()->getLocale()))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextColumn::make('received_minor')->label(__('order_ops.bank.received'))->placeholder('—')
                    ->state(static fn (BankTransferPayment $record): ?string => $record->getAttribute('received_minor') === null ? null : app(MoneyFormatter::class)->formatMinor((int) $record->getAttribute('received_minor'), $record->currency_code, app()->getLocale()))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->sortable()->formatStateUsing(static fn (string $state): string => __('admin.bank_transfer.statuses.'.$state))
                    ->description(static fn (BankTransferPayment $record): ?string => $record->getAttribute('review_overdue') ? (string) __('receipts.admin.review_overdue') : null),
                TextColumn::make('transfer_received_at')->label(__('bank_transfer_infolist.reported_at'))->dateTime()->placeholder('—')->sortable()->toggleable(),
                TextColumn::make('receipts_count')->label(__('receipts.admin.receipts_count'))->numeric()->sortable()
                    ->color(static fn (BankTransferPayment $record): ?string => $record->getAttribute('receipt_reused') ? 'danger' : null)
                    ->description(static fn (BankTransferPayment $record): ?string => $record->getAttribute('receipt_reused') ? (string) __('receipts.admin.reused_short') : null),
                TextColumn::make('expires_at')->label(__('admin.bank_transfer.deadline'))->dateTime()->sortable(),
                TextColumn::make('remaining')->label(__('notification_followups.remaining'))
                    ->state(static fn (BankTransferPayment $record): ?string => ! $record->isOpen() ? null : ($record->expires_at->isPast() ? (string) __('notification_followups.expired') : $record->expires_at->diffForHumans(['parts' => 2, 'syntax' => CarbonInterface::DIFF_ABSOLUTE])))
                    ->placeholder('—'),
                TextColumn::make('iban_snapshot')->label('IBAN')->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->emptyStateHeading(__('order_ops.bank.empty_queue'))
            ->modifyQueryUsing(static fn (Builder $query): Builder => TransferReviewDeadline::withOverdueColumn(BankTransferPayer::select($query))->with('order:id,public_id,order_number')->withExists(['receipts as receipt_reused' => static function (Builder $receipts): void {
                $receipts->getQuery()->whereExists(static fn (QueryBuilder $same) => ReusedReceipts::whereSameFileOnAnotherOrder($same));
            }])->withCount(['receipts', 'receipts as stored_receipts_count' => static function (Builder $receipts): void {
                $receipts->getQuery()->where('bank_transfer_receipts.path', 'not like', BankTransferReceipt::ERASED_PATH_PREFIX.'%');
            }]))
            ->defaultSort('expires_at')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(collect(BankTransferStatus::cases())->mapWithKeys(static fn (BankTransferStatus $s): array => [$s->value => __('admin.bank_transfer.statuses.'.$s->value)])->all())->placeholder(__('order_ops.bank.any_status')),
                Filter::make('amount')->label(__('bank_transfer_infolist.amount_filter'))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
                    ->schema([TextInput::make('amount')->label(__('bank_transfer_infolist.amount_filter'))->rule('regex:'.MinorUnits::INPUT_RULE_PATTERN)])
                    ->query(static fn (Builder $query, array $data): Builder => self::whereExpectedAmount($query, (string) ($data['amount'] ?? ''))),
                // Money that arrived for an order that ended without it being collected has to go back (ODM-32).
                Filter::make('refund_due')->label(__('order_ops.bank.refund_due'))->query(static fn (Builder $query): Builder => self::whereMoneyHeld($query)),
                Filter::make('review_overdue')->label(__('receipts.admin.review_overdue'))->query(static fn (Builder $query): Builder => TransferReviewDeadline::overdue($query)),
            ])
            ->recordActions([
                ViewAction::make(),
                self::decision('approve', true),
                self::decision('reject', false),
                ActionGroup::make([self::reminder(), self::receiptDownload(), self::extension(), self::lateTransfer()]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $money = static fn (BankTransferPayment $record): string => app(MoneyFormatter::class)->format(Money::ofMinor($record->amount_minor, $record->currency_code, app(BaseCurrency::class)->exponentOf($record->currency_code)), app()->getLocale());

        return $schema->columns(1)->components([
            Section::make(__('admin.bank_transfer.title'))->columns(3)->schema([
                TextEntry::make('order.order_number')->label(__('admin.orders.number'))
                    ->url(static fn (BankTransferPayment $record): ?string => self::orderUrl($record)),
                TextEntry::make('payer')->label(__('bank_transfer_infolist.payer'))->placeholder('—')
                    ->state(static fn (BankTransferPayment $record): ?string => self::payerName($record))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextEntry::make('transfer_received_at')->label(__('bank_transfer_infolist.reported_at'))->dateTime()->placeholder('—'),
                TextEntry::make('amount_minor')->label(__('admin.orders.total'))->state($money)->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.bank_transfer.statuses.'.$state)),
                TextEntry::make('bank_name_snapshot')->label(__('bank_transfer_infolist.bank')),
                TextEntry::make('iban_snapshot')->label('IBAN')->copyable(),
                TextEntry::make('expires_at')->label(__('admin.bank_transfer.deadline'))->dateTime(),
                TextEntry::make('decided_at')->label(__('bank_transfer_infolist.decided_at'))->dateTime()->placeholder('—'),
                TextEntry::make('decision_note')->label(__('admin.orders.note'))->placeholder('—')->columnSpan(2),
                TextEntry::make('short_movements')->label(__('payments_admin.bank.short_movements'))->listWithLineBreaks()->placeholder('—')->columnSpanFull()
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
                    ->state(static fn (BankTransferPayment $record): array => DB::table('bank_transfer_short_movements')->where('bank_transfer_payment_id', $record->id)->orderBy('id')->get()
                        ->map(static fn (object $row): string => CarbonImmutable::parse((string) $row->received_on)->format(config()->string('regional.date_format')).' · '.app(MoneyFormatter::class)->formatMinor((int) $row->amount_minor, $record->currency_code, app()->getLocale()))->all()),
            ]),
            Section::make(__('receipts.admin.receipts_count'))->schema([
                self::reusedWarning(),
                RepeatableEntry::make('receipts')->hiddenLabel()->contained(false)->columns(2)->maxItemsForProcessing(50)->schema([
                    TextEntry::make('original_name')->label(__('bank_transfer_infolist.file'))
                        ->icon(Heroicon::OutlinedDocumentText)->color('primary')->weight(FontWeight::Medium)
                        ->url(static fn (BankTransferReceipt $record): ?string => ($payment = BankTransferPayment::query()->find($record->bank_transfer_payment_id)) instanceof BankTransferPayment ? app(ReceiptViewer::class)->url(self::actor(), $payment, $record) : null)
                        ->openUrlInNewTab(),
                    TextEntry::make('uploaded_at')->label(__('bank_transfer_infolist.uploaded_at'))->dateTime(),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBankTransfers::route('/'), 'view' => ViewBankTransfer::route('/{record}')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.bank_transfer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.bank_transfer.title');
    }

    /**
     * A half-typed amount filters nothing.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private static function whereExpectedAmount(Builder $query, string $amount): Builder
    {
        if (preg_match(MinorUnits::INPUT_RULE_PATTERN, $amount) === 1) {
            $query->getQuery()->where('amount_minor', MinorUnits::parse($amount));
        }

        return $query;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private static function whereMoneyHeld(Builder $query): Builder
    {
        $held = $query->getQuery();
        $held->whereNotNull('received_minor')->where('received_minor', '>', 0)->whereNotIn('bank_transfer_payments.status', [BankTransferStatus::Approved->value])
            ->whereExists(static fn ($orders) => $orders->selectRaw('1')->from('orders')->whereColumn('orders.id', 'bank_transfer_payments.order_id')->where('orders.status', OrderStatus::Cancelled->value))
            ->whereNotExists(static fn ($operations) => $operations->selectRaw('1')->from('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
                ->whereColumn('a.order_id', 'bank_transfer_payments.order_id')->where('o.kind', 'capture')->where('o.status', 'succeeded'));

        return $query;
    }

    private static function orderUrl(BankTransferPayment $record): ?string
    {
        $order = $record->order;

        return $order instanceof Order && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
    }

    private static function payerName(BankTransferPayment $record): ?string
    {
        return Auth::user()?->can('view_personal_data') ? BankTransferPayer::name($record) : null;
    }

    private static function reminder(): Action
    {
        return Action::make('remind')
            ->label(__('notification_followups.remind'))
            ->icon(Heroicon::OutlinedBellAlert)
            ->requiresConfirmation()
            ->visible(static fn (BankTransferPayment $record): bool => $record->status === BankTransferStatus::AwaitingTransfer->value && $record->expires_at->isFuture() && (bool) Auth::user()?->can('approve_bank_transfer'))
            ->action(static function (BankTransferPayment $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('approve_bank_transfer'), 403);
                $sent = app(BankTransferReminderAutomation::class)->remindNow($record->id);

                if ($sent) {
                    app(AuditLogger::class)->record('payment', 'transfer_reminded', 'Bank transfer reminder sent', ['payment' => $record->id], $record, $actor);
                }

                $notification = Notification::make()->title(__($sent ? 'notification_followups.reminded' : 'notification_followups.remind_refused'));
                ($sent ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function lateTransfer(): Action
    {
        return Action::make('lateTransfer')
            ->label(__('notification_followups.late.action'))
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('notification_followups.late.help'))
            ->visible(static fn (BankTransferPayment $record): bool => (bool) Auth::user()?->can('approve_bank_transfer') && DB::table('orders')->where('id', $record->order_id)->where('status', OrderStatus::Cancelled->value)->exists()
                && ! DB::table('payment_operations')->where('operation_key', 'capture:bank:'.$record->id)->exists())
            ->schema(static fn (BankTransferPayment $record): array => [
                // Nothing is filled in: the amount must be read from the bank movement, not assumed from the order.
                ...self::movementFields($record, false),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (Action $action, BankTransferPayment $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('approve_bank_transfer'), 403);
                $received = MinorUnits::parse((string) $data['received_amount']);

                if ($received <= 0) {
                    Notification::make()->title(__('bank_transfer_infolist.amount_must_be_positive'))->warning()->send();
                    $action->halt();
                }

                $done = app(BankTransferPayments::class)->recordLateTransfer($record->id, $actor->id, (string) $data['note'], $received, substr((string) $data['received_on'], 0, 10));

                $notification = Notification::make()->title(__($done ? 'notification_followups.late.recorded' : 'notification_followups.late.refused'));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function actor(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private static function receiptDownload(): Action
    {
        return Action::make('downloadReceipt')
            ->label(__('receipts.admin.download'))
            ->color('gray')
            ->visible(static fn (BankTransferPayment $record): bool => (int) ($record->getAttribute('stored_receipts_count') ?? BankTransferReceipt::query()->stored()->where('bank_transfer_payment_id', $record->id)->count()) > 0 && (bool) Auth::user()?->can('approve_bank_transfer'))
            ->schema(static fn (BankTransferPayment $record): array => [
                Select::make('receipt')->label(__('receipts.admin.choose'))->required()->default(fn () => BankTransferReceipt::query()->stored()->where('bank_transfer_payment_id', $record->id)->max('id'))
                    ->options(fn (): array => BankTransferReceipt::query()->stored()->where('bank_transfer_payment_id', $record->id)->orderByDesc('id')->get()->mapWithKeys(static fn (BankTransferReceipt $row): array => [$row->id => $row->original_name.' · '.$row->uploaded_at->format('Y-m-d H:i:s')])->all()),
            ])
            ->action(static function (BankTransferPayment $record, array $data) {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('approve_bank_transfer'), 403);
                $receipt = BankTransferReceipt::query()->stored()->where('bank_transfer_payment_id', $record->id)->whereKey((int) $data['receipt'])->first();
                abort_if($receipt === null, 404);
                app(AuditLogger::class)->record('payment', 'receipt_viewed', 'Bank transfer receipt viewed', ['receipt' => $receipt->id, 'payment' => $record->id], $record, $actor);

                return Storage::disk('local')->download((string) $receipt->path, (string) $receipt->original_name, ['X-Content-Type-Options' => 'nosniff']);
            });
    }

    private static function extension(): Action
    {
        return Action::make('extend')
            ->label(__('payments_admin.bank.extend'))
            ->color('warning')
            ->visible(static fn (BankTransferPayment $record): bool => app(PaymentSettings::class)->bank_transfer_extension_enabled && $record->isOpen() && $record->extended_at === null && (bool) Auth::user()?->can('approve_bank_transfer'))
            ->schema(static fn (): array => [
                TextInput::make('hours')->label(__('payments_admin.bank.hours'))->suffix(__('units.hours'))->numeric()->integer()->required()->minValue(1)->maxValue(app(PaymentSettings::class)->bank_transfer_max_extension_hours),
                Textarea::make('reason')->label(__('payments_admin.bank.reason'))->required()->maxLength(500),
            ])
            ->action(static function (BankTransferPayment $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('approve_bank_transfer') && app(PaymentSettings::class)->bank_transfer_extension_enabled, 403);
                $done = app(BankTransferPayments::class)->extend($record->id, $actor->id, (int) $data['hours'], (string) $data['reason']);

                $notification = Notification::make()->title(__($done ? 'payments_admin.bank.extended' : 'payments_admin.bank.extend_refused'));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function decision(string $name, bool $approve): Action
    {
        return Action::make($name)
            ->label(__('admin.bank_transfer.'.$name))
            ->color($approve ? 'success' : 'danger')
            ->requiresConfirmation()
            ->modalDescription($approve ? (string) __('order_ops.bank.verify_first') : null)
            ->visible(static fn (BankTransferPayment $record): bool => $record->isOpen() && (bool) Auth::user()?->can('approve_bank_transfer'))
            ->schema(static fn (BankTransferPayment $record): array => [
                ...($approve ? [self::reusedWarning(), ...self::movementFields($record), ...self::differenceWarnings($record)] : []),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (BankTransferPayment $record, array $data) use ($approve): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('approve_bank_transfer'), 403);
                $approve ? self::approve($record, $data, $actor) : self::notify(app(BankTransferPayments::class)->reject($record->id, $actor->id, (string) $data['note']), 'admin.bank_transfer.decided');
            });
    }

    private static function reusedWarning(): Callout
    {
        $others = static fn (BankTransferPayment $record): array => app(ReusedReceipts::class)->otherOrders($record->id, (int) $record->order_id);

        return Callout::make(__('receipts.admin.reused_heading'))->danger()
            ->description(static fn (BankTransferPayment $record): string => (string) __('receipts.admin.reused', ['orders' => implode(', ', $others($record))]))
            ->visible(static fn (BankTransferPayment $record): bool => $others($record) !== []);
    }

    /**
     * Said before saving: a short amount does not approve the order, a surplus is promised back.
     *
     * @return array{Callout, Callout, Callout}
     */
    private static function differenceWarnings(BankTransferPayment $record): array
    {
        $difference = static function (Get $get) use ($record): int {
            $typed = trim((string) $get('received_amount'));

            $earlier = $get('add_earlier') === true ? app(BankTransferPayments::class)->shortTotal($record->id) : 0;

            return preg_match('/^\d{1,12}([.,]\d{1,2})?$/', $typed) === 1 ? MinorUnits::parse($typed) + $earlier - $record->amount_minor : 0;
        };

        $deposit = static fn (Get $get): bool => $difference($get) < 0 && app(BankTransferPayments::class)->acceptsAsDeposit((int) $record->amount_minor, $difference($get) + (int) $record->amount_minor);

        return [
            Callout::make(__('order_ops.bank.deposit_warning'))->info()->visible($deposit),
            Callout::make(__('order_ops.bank.short_warning'))->danger()->visible(static fn (Get $get): bool => $difference($get) < 0 && ! $deposit($get)),
            Callout::make(__('order_ops.bank.over_warning'))->warning()->visible(static fn (Get $get): bool => $difference($get) > 0),
        ];
    }

    /**
     * The bank movement the approval rests on (ODM-31): the amount that arrived and its date.
     *
     * @return array{TextInput, Toggle, DatePicker}
     */
    private static function movementFields(BankTransferPayment $record, bool $prefill = true): array
    {
        return [
            // The amount is never filled in on its own: it is read from the bank movement. When the movement shows the whole amount,
            // "All" writes the expected amount in one click; a short payment is still typed by hand.
            TextInput::make('received_amount')->label(__('payments_admin.bank.received_amount'))->required()
                ->suffix($record->currency_code)->live(onBlur: true)
                ->hintAction(Action::make('fillExpectedAmount')->label(__('payments_admin.bank.fill_expected'))->link()
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
                    ->action(static fn (Set $set): mixed => $set('received_amount', str_replace('.', ',', MinorUnits::format((int) $record->amount_minor)))))
                ->helperText(static fn (): ?string => Auth::user()?->can('view_prices') ? (string) __('order_ops.bank.expected', ['amount' => app(MoneyFormatter::class)->formatMinor((int) $record->amount_minor, (string) $record->currency_code, app()->getLocale())]) : null)
                ->rule('regex:'.MinorUnits::INPUT_RULE_PATTERN),
            Toggle::make('add_earlier')->label(__('payments_admin.bank.add_earlier'))->live()
                ->helperText(static fn (): string => (string) __('payments_admin.bank.add_earlier_help', ['amount' => Auth::user()?->can('view_prices') ? app(MoneyFormatter::class)->formatMinor(app(BankTransferPayments::class)->shortTotal($record->id), $record->currency_code, app()->getLocale()) : '—']))
                ->visible(static fn (): bool => $prefill && app(BankTransferPayments::class)->shortTotal($record->id) > 0),
            DatePicker::make('received_on')->label(__('payments_admin.bank.received_on'))->required()
                ->default(static fn (): ?string => $prefill ? app(ShopClock::class)->today() : null)->maxDate(static fn (): string => app(ShopClock::class)->today()),
        ];
    }

    /**
     * A short amount rejects the transfer instead (ODM-32); a surplus is approved and promised back.
     *
     * @param  array<string, mixed>  $data
     */
    private static function approve(BankTransferPayment $record, array $data, User $actor): void
    {
        $service = app(BankTransferPayments::class);
        $received = MinorUnits::parse((string) $data['received_amount']);
        $receivedOn = substr((string) $data['received_on'], 0, 10);
        $addEarlier = ($data['add_earlier'] ?? false) === true;
        $total = $received + ($addEarlier ? $service->shortTotal($record->id) : 0);

        if ($total < $record->amount_minor && ! $service->acceptsAsDeposit((int) $record->amount_minor, $total)) {
            self::notify($service->rejectShort($record->id, $actor->id, $received, $receivedOn, (string) $data['note']), 'payments_admin.bank.short_rejected', 'warning');

            return;
        }

        $done = $service->approve($record->id, $actor->id, (string) $data['note'], $received, $receivedOn, $addEarlier);
        self::notify($done, match (true) {
            $total > $record->amount_minor => 'payments_admin.bank.overpaid',
            $total < $record->amount_minor => 'payments_admin.bank.deposit_approved',
            default => 'admin.bank_transfer.decided',
        });
    }

    private static function notify(bool $done, string $success, string $successStatus = 'success'): void
    {
        $notification = Notification::make()->title(__($done ? $success : 'admin.bank_transfer.too_late'));
        ($done ? $notification->status($successStatus) : $notification->warning())->send();
    }
}
