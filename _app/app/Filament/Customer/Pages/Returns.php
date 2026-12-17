<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Actions\Returns\SubmitReturnRequest;
use App\Data\Returns\ReturnableLine;
use App\Data\Returns\ReturnSubmission;
use App\Enums\CustomerNavigationGroup;
use App\Enums\OrderStatus;
use App\Enums\ReturnContactChannel;
use App\Enums\ReturnFileKind;
use App\Enums\ReturnReason;
use App\Exceptions\Returns\ReturnRequestException;
use App\Filament\Customer\Concerns\ConfiguresListTable;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Models\Order;
use App\Models\User;
use App\Rules\ValidIban;
use App\Services\Localization\SizeFormatter;
use App\Services\Returns\MemberReturnRefunds;
use App\Services\Returns\ReturnCustomerSteps;
use App\Services\Returns\ReturnEligibility;
use App\Services\Returns\ReturnFiles;
use App\Services\Returns\ReturnOverview;
use App\Services\Services\DisputedInstallation;
use App\Settings\ReturnSettings;
use App\Settings\SecuritySettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;
use UnitEnum;

/**
 * The member's returns at /iadeler/ (CP-02). It opens requests through the same CreateReturnRequest action as the order
 * page (IAD-13) and lists only the signed-in user's own requests.
 */
final class Returns extends Page implements HasTable
{
    use ConfiguresListTable;
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Shopping;

    #[\Override]
    protected static ?int $navigationSort = 20;

    public static function getNavigationLabel(): string
    {
        return __('customer.returns.title');
    }

    public function getTitle(): string
    {
        return __('customer.returns.title');
    }

    /**
     * @return array<int, array{id: string, order: string, status: string, reason: string, refund: string|null, late: bool, code: string|null, note: string|null, can_cancel: bool, can_reply: bool, can_account: bool, can_prove: bool, exchange_url: string|null}>
     */
    public function rows(): array
    {
        $steps = app(ReturnCustomerSteps::class);
        $overview = app(ReturnOverview::class);
        $refunds = app(MemberReturnRefunds::class)->forMember((int) Auth::id());

        return DB::table('returns as r')->join('orders as o', 'o.id', '=', 'r.order_id')->where('r.user_id', Auth::id())->orderByDesc('r.id')->limit(100)
            ->get(['r.*', 'o.order_number'])
            ->map(static function (stdClass $row) use ($steps, $overview, $refunds): array {
                $details = $overview->for($row, app()->getLocale());

                return [
                    'id' => (string) $row->public_id,
                    'order' => (string) $row->order_number,
                    'status' => $details['status'],
                    'reason' => (string) __('customer.returns.reasons.'.$row->reason_code),
                    'refund' => $refunds[(int) $row->id] ?? null,
                    'late' => (bool) $row->is_late,
                    'code' => $details['code'],
                    'note' => $details['note'],
                    'can_cancel' => $steps->mayCancel($row),
                    'can_reply' => $steps->mayReply($row),
                    'can_account' => $steps->mayGiveAccount($row),
                    'can_prove' => $steps->mayProveShipment($row),
                    'exchange_url' => $details['exchange_url'],
                ];
            })->values()->all();
    }

    public function table(Table $table): Table
    {
        return $this->withEmptyState(
            $table
                ->records(fn (): array => collect($this->rows())->keyBy('id')->all())
                ->paginated(false)
                ->columns([
                    TextColumn::make('order')->label(__('customer.orders.number')),
                    TextColumn::make('reason')->label(__('customer.returns.reason')),
                    TextColumn::make('status')->label(__('customer.orders.status'))->badge()
                        ->description(static fn (array $record): ?string => match (true) {
                            $record['code'] !== null => __('customer.returns.shipping_code').': '.$record['code'],
                            $record['note'] !== null => __('returns.page.staff_note').': '.$record['note'],
                            default => null,
                        })
                        ->suffix(static fn (array $record): string => $record['late'] ? ' · '.__('customer.returns.late') : ''),
                    TextColumn::make('refund')->label(__('customer_identity.returns.refund'))->placeholder('—'),
                ])
                ->recordActions([
                    Action::make('details')->label(__('returns.page.details'))->icon(Heroicon::OutlinedEye)
                        ->modalHeading(__('returns.page.details'))->modalSubmitAction(false)->modalCancelActionLabel(__('returns.page.close'))
                        ->modalContent(fn (array $record): View => view('filament.customer.return-details', ['overview' => app(ReturnOverview::class)->for($this->own((string) $record['id']), app()->getLocale())])),
                    Action::make('reply')->label(__('returns.page.reply'))->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->visible(static fn (array $record): bool => $record['can_reply'])
                        ->schema([
                            Textarea::make('message')->label(__('returns.page.reply_message'))->required()->maxLength(2000),
                            $this->photoField('photos', __('returns.page.reply_photos')),
                        ])
                        ->action(function (array $record, array $data, Action $action): void {
                            $this->step(fn () => app(ReturnCustomerSteps::class)->reply($this->own((string) $record['id'])->public_id, (string) $data['message'], array_values(array_map(strval(...), (array) ($data['photos'] ?? []))), (int) Auth::id()), __('returns.page.replied'), $action);
                        }),
                    Action::make('shipmentProof')->label(__('consumer_rights.proof.send'))->icon(Heroicon::OutlinedTruck)
                        ->visible(static fn (array $record): bool => $record['can_prove'])
                        ->schema([TextInput::make('reference')->label(__('consumer_rights.proof.reference'))->helperText(__('consumer_rights.proof.hint'))->required()->maxLength(128)])
                        ->action(function (array $record, array $data, Action $action): void {
                            $this->step(fn () => app(ReturnCustomerSteps::class)->proveShipment($this->own((string) $record['id'])->public_id, (string) $data['reference']), __('consumer_rights.proof.saved'), $action);
                        }),
                    Action::make('iban')->label(__('returns.page.iban_action'))->icon(Heroicon::OutlinedBanknotes)
                        ->visible(static fn (array $record): bool => $record['can_account'])
                        ->schema([
                            TextInput::make('holder')->label(__('returns.page.holder'))->required()->maxLength(255),
                            TextInput::make('iban')->label(__('returns.page.iban'))->required()->maxLength(42)->rule(new ValidIban),
                        ])
                        ->action(function (array $record, array $data, Action $action): void {
                            $this->step(fn () => app(ReturnCustomerSteps::class)->giveAccount($this->own((string) $record['id'])->public_id, (string) $data['iban'], (string) $data['holder']), __('returns.page.iban_saved'), $action);
                        }),
                    Action::make('exchange')->label(__('returns.page.exchange_link'))->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->visible(static fn (array $record): bool => $record['exchange_url'] !== null)
                        ->url(static fn (array $record): ?string => $record['exchange_url']),
                    Action::make('cancelRequest')->label(__('returns.page.cancel'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                        ->visible(static fn (array $record): bool => $record['can_cancel'])
                        ->requiresConfirmation()->modalDescription(__('returns.page.cancel_confirm'))
                        ->action(function (array $record): void {
                            $this->step(fn () => app(ReturnCustomerSteps::class)->cancel($this->own((string) $record['id'])->public_id, (int) Auth::id()), __('returns.page.cancelled'));
                        }),
                ]),
            __('customer.returns.empty'),
            Orders::getUrl(),
            __('customer.empty_actions.my_orders'),
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createReturn')
                ->label(__('customer.returns.create'))
                ->schema([
                    Select::make('order_id')->label(__('customer.returns.order'))->required()->live()
                        // Delivered orders, and orders whose installation the customer refused (a damaged product, say).
                        ->options(static fn (): array => Order::query()->where('user_id', Auth::id())->where(static fn ($query) => $query->whereIn('status', OrderStatus::receivedValues())->orWhereIn('id', app(DisputedInstallation::class)->orderIds()))->orderByDesc('id')->pluck('order_number', 'id')->all()),
                    Select::make('reason')->label(__('customer.returns.reason'))->required()->live()
                        ->options(fn (Get $get): array => $this->reasonOptions((int) $get('order_id'))),
                    Group::make()->schema(fn (Get $get): array => $this->lineFields((int) $get('order_id'), ReturnReason::tryFrom((string) $get('reason'))))->key('lines'),
                    Textarea::make('description')->label(__('customer.returns.description'))
                        ->required(static fn (Get $get): bool => $get('reason') !== ReturnReason::Withdrawal->value)
                        ->helperText(static fn (Get $get): ?string => $get('reason') === ReturnReason::Withdrawal->value ? (string) __('returns.form.description_optional') : null)
                        ->maxLength(2000),
                    Select::make('contact_channel')->label(__('returns.form.contact_channel'))
                        ->options(collect(ReturnContactChannel::cases())->mapWithKeys(static fn (ReturnContactChannel $channel): array => [$channel->value => (string) __('returns.form.channels.'.$channel->value)])->all()),
                    $this->photoField('photos', __('customer.returns.photos'))
                        ->required(static fn (Get $get): bool => $get('reason') !== null && $get('reason') !== ReturnReason::Withdrawal->value),
                ])
                ->action(function (array $data, Action $action): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);
                    $order = Order::query()->where('id', (int) $data['order_id'])->where('user_id', $actor->id)->firstOrFail();
                    $submission = ReturnSubmission::fromInput((string) $data['reason'], (array) ($data['quantities'] ?? []), (string) ($data['description'] ?? ''), array_values(array_map(strval(...), (array) ($data['photos'] ?? []))), $data['contact_channel'] ?? null, (array) ($data['measured_width'] ?? []), (array) ($data['measured_height'] ?? []));

                    $this->step(fn () => app(SubmitReturnRequest::class)->handle($order, $submission, $actor->id), __('customer.returns.created'), $action);
                }),
        ];
    }

    /**
     * A withdrawal is offered only when some line of the order may be withdrawn (IAD-02).
     *
     * @return array<string, string>
     */
    private function reasonOptions(int $orderId): array
    {
        $lines = $this->returnableLines($orderId);

        return collect(ReturnReason::cases())
            ->filter(static fn (ReturnReason $reason): bool => $lines === [] || array_any($lines, static fn (ReturnableLine $line): bool => $line->accepts($reason)))
            ->mapWithKeys(static fn (ReturnReason $reason): array => [$reason->value => (string) __('customer.returns.reasons.'.$reason->value)])->all();
    }

    /**
     * One quantity field per line; a line the reason or its history excludes stays visible, disabled, with the reason why (IAD-07, IAD-15).
     *
     * @return list<Component>
     */
    private function lineFields(int $orderId, ?ReturnReason $reason): array
    {
        if (! $reason instanceof ReturnReason) {
            return [];
        }

        $lines = $this->returnableLines($orderId);
        $fields = $lines === [] ? [] : [Text::make((string) __('returns.form.lines_hint'))];

        foreach ($lines as $line) {
            $blocked = $line->blockedReason($reason);
            $title = $this->lineTitle($line);
            $fields[] = TextInput::make('quantities.'.$line->itemId)->label((string) __('returns.form.quantity', ['title' => $title]))
                ->integer()->minValue(0)->maxValue($line->available)->disabled($blocked !== null)
                ->helperText((string) ($blocked === null ? __('returns.form.available', ['count' => $line->available]) : __('returns.blocked.'.$blocked)));

            if ($reason === ReturnReason::WrongSize && $blocked === null) {
                $fields[] = Fieldset::make($title)->contained(false)->columns(2)->schema([
                    TextInput::make('measured_width.'.$line->itemId)->label(__('returns.form.measured_width'))->integer()->minValue(1),
                    TextInput::make('measured_height.'.$line->itemId)->label(__('returns.form.measured_height'))->integer()->minValue(1),
                ]);
            }
        }

        return $fields;
    }

    /**
     * Two lines of the same product differ only by their size, so a made-to-measure line carries it in its name (TD-100, TD-117).
     */
    private function lineTitle(ReturnableLine $line): string
    {
        if ($line->widthMm === null || $line->heightMm === null) {
            return $line->title;
        }

        return $line->title.' ('.app(SizeFormatter::class)->centimetreSize($line->widthMm, $line->heightMm, app()->getLocale()).')';
    }

    /**
     * @return array<int, ReturnableLine>
     */
    private function returnableLines(int $orderId): array
    {
        $order = Order::query()->where('id', $orderId)->where('user_id', Auth::id())->first();

        return $order instanceof Order ? app(ReturnEligibility::class)->lines($order) : [];
    }

    private function photoField(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)->label($label)->multiple()->image()->disk('local')->directory('returns/tmp')->visibility('private')->acceptedFileTypes(app(ReturnFiles::class)->acceptedMimes(ReturnFileKind::Photo))->maxFiles(app(ReturnSettings::class)->max_photos)->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes());
    }

    private function own(string $publicId): stdClass
    {
        $return = DB::table('returns')->where('public_id', $publicId)->where('user_id', Auth::id())->first();
        abort_if($return === null, 404);

        return $return;
    }

    /**
     * A rule refusal keeps the opened window (and what the member typed) when the action is given, so the member can fix it and send again.
     */
    private function step(Closure $run, string $success, ?Action $action = null): void
    {
        try {
            $run();
        } catch (ReturnRequestException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
            $action?->halt();

            return;
        }

        // The table keeps the rows it read before the step: they are read again so the status and the buttons are the new ones (TD-035).
        $this->flushCachedTableRecords();

        Notification::make()->title($success)->success()->send();
    }

    protected static function addressKey(): string
    {
        return 'returns';
    }
}
