<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Actions\Service\CreateServiceRequest;
use App\Actions\Service\SubmitServiceRequest;
use App\Data\Service\ServiceSubmission;
use App\Enums\CustomerNavigationGroup;
use App\Enums\OrderStatus;
use App\Exceptions\Service\ServiceRequestException;
use App\Filament\Customer\Concerns\ConfiguresListTable;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Models\Order;
use App\Models\User;
use App\Services\Localization\SizeFormatter;
use App\Services\Service\ServicePaidWork;
use App\Services\Service\ServiceRequestWorkflow;
use App\Services\Service\ServiceVideos;
use App\Settings\ReturnSettings;
use App\Settings\SecuritySettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * The member's service requests at /servis-taleplerim/ (IAD-69). A request is opened for a line of one of the member's
 * own delivered orders; the page shows the status, the warranty suggestion and the staff's messages, never internal notes (IAD-76).
 */
final class ServiceRequests extends Page implements HasTable
{
    use ConfiguresListTable;
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Support;

    #[\Override]
    protected static ?int $navigationSort = 20;

    public static function getNavigationLabel(): string
    {
        return __('customer.service.title');
    }

    public function getTitle(): string
    {
        return __('customer.service.title');
    }

    /**
     * @return list<array{offer: string|null, decision: string|null, can_decide: bool, id: string, order: string, fault: string, status: string, warranty: string, messages: list<array{from: string, body: string}>, open: bool}>
     */
    public function rows(): array
    {
        $rows = [];

        $requests = DB::table('service_requests as s')->join('orders as o', 'o.id', '=', 's.order_id')->where('s.user_id', Auth::id())->orderByDesc('s.id')->limit(100)
            ->get(['s.id', 's.public_id', 'o.order_number', 's.fault_type_key', 's.status', 's.warranty_result']);

        // One query for the messages of every listed request, not one per request.
        $messages = DB::table('activity_log')->where('log_name', 'service_request')->where('subject_type', 'service_request')->whereIn('subject_id', $requests->pluck('id')->all())
            ->where('description', 'service_request.message')->orderBy('id')->get(['subject_id', 'properties'])->groupBy('subject_id');

        $paidWork = app(ServicePaidWork::class);

        foreach ($requests as $row) {
            $offerRow = DB::table('service_requests')->where('id', $row->id)->firstOrFail();
            $rows[] = [
                'offer' => $offerRow->paid_work_offered_at === null ? null : $paidWork->offerText((string) $row->public_id, app()->getLocale()),
                'decision' => $offerRow->paid_work_decision === null ? null : (string) __('returns.paid_work.'.$offerRow->paid_work_decision.'_state'),
                'can_decide' => $paidWork->isOpen($offerRow),
                'id' => (string) $row->public_id,
                'order' => (string) $row->order_number,
                'fault' => (string) __('customer.service.faults.'.$row->fault_type_key),
                'status' => (string) __('customer.service.statuses.'.$row->status),
                'warranty' => (string) __('customer.service.results.'.$row->warranty_result),
                'messages' => array_values(($messages->get($row->id) ?? collect())->pluck('properties')
                    ->map(static function (mixed $json): array {
                        $properties = (array) json_decode((string) $json, true);

                        return ['from' => (string) __('customer.service.from_'.($properties['from'] ?? 'staff')), 'body' => (string) ($properties['body'] ?? '')];
                    })->all()),
                'open' => $row->status !== 'closed',
            ];
        }

        return $rows;
    }

    public function table(Table $table): Table
    {
        return $this->withEmptyState(
            $table
                ->records(fn (): array => collect($this->rows())->keyBy('id')->all())
                ->paginated(false)
                ->columns([
                    TextColumn::make('order')->label(__('customer.orders.number'))
                        ->description(static fn (array $record): string => $record['fault']),
                    TextColumn::make('status')->label(__('customer.orders.status'))->badge()
                        ->description(static fn (array $record): string => __('customer.service.warranty_suggestion').': '.$record['warranty']),
                    TextColumn::make('offer')->label(__('returns.paid_work.title'))->wrap()->placeholder('—')
                        ->description(static fn (array $record): ?string => $record['decision']),
                    TextColumn::make('messages')->label(__('customer_extra.service.messages'))->wrap()->listWithLineBreaks()
                        ->state(static fn (array $record): array => array_map(static fn (array $message): string => $message['from'].': '.$message['body'], $record['messages'])),
                ])
                ->recordActions([
                    Action::make('approvePaid')->label(__('returns.paid_work.approve'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                        ->visible(static fn (array $record): bool => $record['can_decide'])->requiresConfirmation()->modalDescription(static fn (array $record): ?string => $record['offer'])
                        ->action(fn (array $record) => $this->answerPaidWork((string) $record['id'], true)),
                    Action::make('declinePaid')->label(__('returns.paid_work.decline'))->icon(Heroicon::OutlinedXCircle)->color('gray')
                        ->visible(static fn (array $record): bool => $record['can_decide'])->requiresConfirmation()->modalDescription(static fn (array $record): ?string => $record['offer'])
                        ->action(fn (array $record) => $this->answerPaidWork((string) $record['id'], false)),
                    Action::make('reply')->label(__('customer.service.send'))->icon(Heroicon::OutlinedPaperAirplane)
                        ->visible(static fn (array $record): bool => $record['open'])
                        ->modalHeading(__('customer.service.reply'))
                        ->schema([Textarea::make('body')->label(__('customer.service.reply'))->required()->maxLength(2000)])
                        ->action(fn (array $record, array $data) => $this->reply((string) $record['id'], (string) $data['body'])),
                ]),
            __('customer.service.empty'),
            Orders::getUrl(),
            __('customer.empty_actions.my_orders'),
        )->emptyStateActions([
            // The same form as the header button, so an empty list can start a request right away (error-empty-states.md §3).
            Action::make('createFirst')->label(__('customer.service.create'))->button()->action(fn (): mixed => $this->mountAction('createServiceRequest')),
            Action::make('next')->label(__('customer.empty_actions.my_orders'))->url(Orders::getUrl())->link(),
        ]);
    }

    public function answerPaidWork(string $publicId, bool $approved): void
    {
        abort_unless(DB::table('service_requests')->where('public_id', $publicId)->where('user_id', Auth::id())->exists(), 404);

        try {
            app(ServicePaidWork::class)->decide($publicId, $approved, 'customer', (int) Auth::id());
            Notification::make()->title(__('returns.paid_work.'.($approved ? 'approved' : 'declined')))->success()->send();
        } catch (ServiceRequestException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
        }
    }

    public function reply(string $publicId, string $body): void
    {
        $owned = DB::table('service_requests')->where('public_id', $publicId)->where('user_id', Auth::id())->exists();
        abort_unless($owned, 404);

        if (trim($body) === '') {
            return;
        }

        try {
            app(ServiceRequestWorkflow::class)->addMessage($publicId, mb_substr(trim($body), 0, 2000), (int) Auth::id(), true);
            Notification::make()->title(__('customer.service.reply_sent'))->success()->send();
        } catch (ServiceRequestException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        $settings = app(ReturnSettings::class);

        return [
            Action::make('createServiceRequest')
                ->label(__('customer.service.create'))
                ->schema([
                    Select::make('order_id')->label(__('customer.returns.order'))->required()->live()
                        ->options(static fn (): array => Order::query()->where('user_id', Auth::id())->whereIn('status', OrderStatus::receivedValues())->orderByDesc('id')->pluck('order_number', 'id')->all()),
                    Select::make('order_item_id')->label(__('customer.service.line'))->required()
                        ->options(static fn (Get $get): array => self::lineOptions((int) $get('order_id'))),
                    Select::make('fault')->label(__('customer.service.fault'))->required()
                        ->options(collect(CreateServiceRequest::FAULT_TYPES)->mapWithKeys(static fn (string $fault): array => [$fault => (string) __('customer.service.faults.'.$fault)])->all()),
                    Textarea::make('description')->label(__('customer.returns.description'))->required()->minLength($settings->min_description_chars)->maxLength(2000),
                    TextInput::make('contact_name')->label(__('customer.service.contact_name'))->required()->maxLength(200)->default(static fn (): ?string => Auth::user()?->name),
                    TextInput::make('contact_phone')->label(__('customer.service.contact_phone'))->required()->tel()->maxLength(32)->default(static fn (): ?string => Auth::user()?->phone),
                    FileUpload::make('photos')->label(__('customer.returns.photos'))->required(static fn (Get $get): bool => (array) $get('videos') === [])->multiple()->image()->disk('local')->directory('service/tmp')->visibility('private')->maxFiles($settings->max_photos)->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
                    FileUpload::make('videos')->label(__('customer.service.videos'))->multiple()->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/webm'])->disk('local')->directory('service/tmp')->visibility('private')->maxFiles(2)->maxSize(app(ServiceVideos::class)->limitKilobytes()),
                ])
                ->action(function (array $data): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);
                    $order = Order::query()->where('id', (int) $data['order_id'])->where('user_id', $actor->id)->firstOrFail();
                    $submission = new ServiceSubmission((int) $data['order_item_id'], (string) $data['fault'], (string) $data['description'], (string) $data['contact_name'], (string) $data['contact_phone'],
                        array_values(array_map(strval(...), (array) ($data['photos'] ?? []))), array_values(array_map(strval(...), (array) ($data['videos'] ?? []))));

                    try {
                        $result = app(SubmitServiceRequest::class)->handle($order, $submission, $actor->email, $actor->id);
                    } catch (ServiceRequestException $exception) {
                        Notification::make()->title($exception->userMessage())->danger()->send();

                        return;
                    }

                    if ($result['warning'] !== null) {
                        Notification::make()->title($result['warning'])->warning()->send();
                    }

                    Notification::make()->title(__('customer.service.created'))->success()->send();
                }),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function lineOptions(int $orderId): array
    {
        $order = Order::query()->where('id', $orderId)->where('user_id', Auth::id())->first();

        if (! $order instanceof Order) {
            return [];
        }

        // Two lines of one product differ only by their size, so the size is part of the label.
        return DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get(['id', 'line_no', 'product_title_snapshot', 'width_mm', 'height_mm'])
            ->mapWithKeys(static fn (object $item): array => [(int) $item->id => $item->line_no.'. '.$item->product_title_snapshot.($item->width_mm === null || $item->height_mm === null ? '' : ' · '.app(SizeFormatter::class)->centimetreSize((int) $item->width_mm, (int) $item->height_mm, app()->getLocale()))])->all();
    }

    protected static function addressKey(): string
    {
        return 'service_requests';
    }
}
