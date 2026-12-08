<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRequests;

use App\Enums\OrderAddressKind;
use App\Enums\OrderStatus;
use App\Enums\ServiceRequestStatus;
use App\Exceptions\Service\ServiceRequestException;
use App\Filament\Resources\ServiceRequests\Actions\ServiceCaseActions;
use App\Filament\Resources\ServiceRequests\Pages\ListServiceRequests;
use App\Filament\Resources\ServiceRequests\Pages\ViewServiceRequest;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\OrderInvoicesSection;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\QueueBulkAction;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Filament\Support\WaitingQueue;
use App\Models\Activity;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Notifications\StaffAlerts;
use App\Services\Orders\OrderServiceArea;
use App\Services\Service\ServicePaidWork;
use App\Services\Service\ServiceRequestWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service requests for staff (docs/06-panels/blueprints/admin-service-request.md). Moves go through ServiceRequestWorkflow;
 * every action re-checks its permission inside the action. Contact data needs `view_personal_data`; internal notes never
 * reach the customer (IAD-76).
 */
final class ServiceRequestResource extends Resource implements WaitingQueue
{
    /** action => [from statuses, target status, note required] */
    private const array STEPS = [
        'triage' => [['submitted'], 'triaged', false],
        'requestInfo' => [['triaged'], 'info_requested', true],
        'remoteResolve' => [['triaged'], 'remote_resolved', false],
        'scheduleAppointment' => [['triaged'], 'appointment_scheduled', false],
        'shipPart' => [['triaged'], 'part_shipped', false],
        'decline' => [['triaged'], 'declined', true],
        'resolve' => [['appointment_scheduled', 'part_shipped'], 'resolved', false],
        'close' => [['remote_resolved', 'resolved', 'declined'], 'closed', false],
    ];

    /** Steps that settle or end a request: asked once more before they run, as they cannot be taken back from this screen. */
    private const array CONFIRMED_STEPS = ['triage', 'remoteResolve', 'resolve', 'close'];

    #[\Override]
    protected static ?string $model = ServiceRequest::class;

    #[\Override]
    protected static ?string $slug = 'service-request';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order')->label(__('admin.orders.number'))->state(static fn (ServiceRequest $record): string => (string) $record->getAttribute('order_number'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'order_id', 'orders', 'order_number', $search)),
                TextColumn::make('customer_name')->label(__('admin.orders.customer'))->placeholder('—')->state(static fn (ServiceRequest $record): string => $record->contact_name)
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('product')->label(__('admin.orders.product'))->placeholder('—')->wrap()->toggleable()
                    ->state(static fn (ServiceRequest $record): ?string => is_string($record->getAttribute('product_name')) ? $record->getAttribute('product_name') : null),
                TextColumn::make('district')->label(__('store.checkout.district'))->placeholder('—')->toggleable()
                    ->state(static fn (ServiceRequest $record): ?string => is_string($record->getAttribute('ship_district')) ? $record->getAttribute('ship_district') : null)
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('fault_type_key')->label(__('admin.service.fault'))->formatStateUsing(static fn (string $state): string => (string) __('customer.service.faults.'.$state)),
                TextColumn::make('warranty_result')->label(__('admin.service.warranty'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.service.results.'.$state)),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('customer.service.statuses.'.$state)),
                TextColumn::make('assignee')->label(__('service_admin.assignee'))->placeholder('—')->toggleable()
                    ->state(static fn (ServiceRequest $record): ?string => is_string($record->getAttribute('assignee_name')) ? $record->getAttribute('assignee_name') : null),
                TextColumn::make('awaiting_reply')->label(__('order_ops.service_reply.column'))->badge()->color('warning')->placeholder('—')
                    ->state(static fn (ServiceRequest $record): ?string => $record->getAttribute('latest_sender') === 'customer' && ! in_array($record->status, ['resolved', 'declined', 'closed'], true) ? (string) __('order_ops.service_reply.waiting') : null),
                TextColumn::make('age')->label(__('order_ops.opened_at'))->since()->state(static fn (ServiceRequest $record): mixed => $record->getAttribute('created_at'))
                    ->color(static fn (ServiceRequest $record): ?string => ServiceRequestQueues::isLate($record) ? 'danger' : null),
                TextColumn::make('created_at')->label(__('admin.stock.when'))->dateTime()->sortable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'latest_sender' => ServiceRequestQueues::latestSender(),
                'order_number' => RowLookup::value('orders', 'order_number', 'service_requests', 'order_id'),
                'assignee_name' => RowLookup::value('users', 'name', 'service_requests', 'assigned_user_id'),
                'product_name' => DB::table('order_items')->select('product_title_snapshot')->whereColumn('order_items.id', 'service_requests.order_item_id')->limit(1),
                'ship_district' => DB::table('order_addresses')->selectRaw('max(district_name)')->whereColumn('order_addresses.order_id', 'service_requests.order_id')->where('kind', OrderAddressKind::Shipping->value),
            ]))
            // The open view serves the longest wait first.
            ->defaultSort(static function (Builder $query, ListServiceRequests $livewire): Builder {
                $query->getQuery()->orderBy('service_requests.id', $livewire->activeTab === ServiceRequestQueues::OPEN ? 'asc' : 'desc');

                return $query;
            })
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(ServiceRequestStatus::class)),
                Filter::make('mine')->label(__('service_admin.mine'))->toggle()->query(static function (Builder $query): Builder {
                    $query->getQuery()->where('service_requests.assigned_user_id', (int) Auth::id());

                    return $query;
                }),
                Filter::make('unassigned')->label(__('service_admin.unassigned'))->toggle()->query(static function (Builder $query): Builder {
                    $query->getQuery()->whereNull('service_requests.assigned_user_id');

                    return $query;
                }),
            ])
            ->toolbarActions([BulkActionGroup::make([self::triageSelected()])])
            ->recordActions([ViewAction::make(), ActionGroup::make(self::actions())->label(__('order_ops.return_groups.row'))->button()->color('gray')]);
    }

    private static function triageSelected(): BulkAction
    {
        return QueueBulkAction::make(
            'triageSelected',
            static fn (Model $record): bool => $record instanceof ServiceRequest && self::mayAct($record) && $record->status === 'submitted',
            static function (Model $record): void {
                assert($record instanceof ServiceRequest);
                app(ServiceRequestWorkflow::class)->move($record->public_id, 'triaged', self::actor($record)->id);
            },
            static fn (): bool => (bool) Auth::user()?->can('Update:ServiceRequest'),
            ServiceRequestException::class,
        )->label(__('admin_queue_tables.triage_selected'));
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(self::waitingQuery());
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<ServiceRequest>
     */
    public static function waitingQuery(): Builder
    {
        return ServiceRequestQueues::attention(ServiceRequest::query());
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.service.title'))->columns(3)->schema([
                TextEntry::make('order')->label(__('admin.orders.number'))->state(static fn (ServiceRequest $record): string => (string) DB::table('orders')->where('id', $record->order_id)->value('order_number'))
                    ->url(static fn (ServiceRequest $record): ?string => ServiceRequestDetails::orderUrl($record->order_id)),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('customer.service.statuses.'.$state)),
                TextEntry::make('warranty_result')->label(__('admin.service.warranty'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.service.results.'.$state)),
                TextEntry::make('fault_type_key')->label(__('admin.service.fault'))->formatStateUsing(static fn (string $state): string => (string) __('customer.service.faults.'.$state)),
                TextEntry::make('product')->label(__('admin.orders.product'))->state(static fn (ServiceRequest $record): string => (string) DB::table('order_items')->where('id', $record->order_item_id)->value('product_title_snapshot')),
                TextEntry::make('assignee')->label(__('service_admin.assignee'))->placeholder('—')
                    ->state(static fn (ServiceRequest $record): ?string => $record->assigned_user_id === null ? null : (string) DB::table('users')->where('id', $record->assigned_user_id)->value('name')),
                TextEntry::make('files')->label(__('admin.service.files'))->state(static fn (ServiceRequest $record): int => DB::table('service_request_files')->where('service_request_id', $record->id)->count()),
                TextEntry::make('appointment_id')->label(__('admin.service.appointment'))->placeholder('—')->state(static fn (ServiceRequest $record): ?string => $record->appointment_id === null ? null : ServiceVisitLabel::of(DB::table('appointments')->where('id', $record->appointment_id)->first(['scheduled_start_at', 'status'])))
                    ->url(static fn (ServiceRequest $record): ?string => ServiceVisitLabel::url($record->appointment_id)),
                TextEntry::make('part_order_id')->label(__('admin.service.part_order'))->placeholder('—')->state(static fn (ServiceRequest $record): ?string => $record->part_order_id === null ? null : (string) DB::table('orders')->where('id', $record->part_order_id)->value('order_number'))
                    ->url(static fn (ServiceRequest $record): ?string => ServiceRequestDetails::orderUrl($record->part_order_id)),
                TextEntry::make('description')->label(__('customer.returns.description'))->columnSpanFull(),
                ...ServiceRequestDetails::contact(),
            ]),
            Section::make(__('service_admin.paid_section'))->columns(3)
                ->visible(static fn (ServiceRequest $record): bool => DB::table('service_requests')->where('id', $record->id)->whereNotNull('paid_work_offered_at')->exists())
                ->schema([
                    TextEntry::make('paid_offer')->label(__('service_admin.work'))->columnSpan(2)->state(static fn (ServiceRequest $record): string => app(ServicePaidWork::class)->offerText($record->public_id, 'tr')),
                    TextEntry::make('paid_state')->label(__('service_admin.paid_state'))->state(static function (ServiceRequest $record): string {
                        $decision = DB::table('service_requests')->where('id', $record->id)->value('paid_work_decision');

                        return $decision === null ? (string) __('service_admin.waiting') : (string) __('service_admin.decisions.'.$decision);
                    }),
                ]),
            Section::make(__('service_admin.warranty_override'))
                ->visible(static fn (ServiceRequest $record): bool => DB::table('warranty_registrations')->where('order_item_id', $record->order_item_id)->whereNotNull('override_end_date')->exists())
                ->schema([
                    TextEntry::make('overrides')->hiddenLabel()->listWithLineBreaks()->state(static fn (ServiceRequest $record): array => DB::table('warranty_registrations')->where('order_item_id', $record->order_item_id)->whereNotNull('override_end_date')->get()
                        ->map(static fn (object $row): string => __('documents.components.'.$row->component_key).': '.app(ShopClock::class)->displayDate((string) $row->override_end_date).' — '.$row->override_note)->all()),
                ]),
            ServiceRequestDetails::files(),
            OrderInvoicesSection::make(),
            Section::make(__('admin.service.timeline'))->schema([
                RepeatableEntry::make('timeline')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(200)
                    ->state(static fn (ServiceRequest $record): array => self::timeline($record))
                    ->schema([
                        TextEntry::make('kind')->label(__('admin.service.kind')),
                        TextEntry::make('author')->label(__('service_timeline.author'))->badge()
                            ->color(static fn (string $state): string => match (true) {
                                $state === (string) __('service_timeline.customer') => 'info',
                                $state === (string) __('service_timeline.system') => 'gray',
                                default => 'success',
                            }),
                        TextEntry::make('text')->label(__('admin.orders.note')),
                        TextEntry::make('when')->label(__('admin.stock.when')),
                    ]),
            ]),
        ]);
    }

    /**
     * The record page's header: the next step, talking to the customer and the work on the case, each in its own menu.
     *
     * @return list<ActionGroup>
     */
    public static function headerGroups(): array
    {
        $actions = collect(self::actions())->keyBy(static fn (Action $action): string => (string) $action->getName());
        $group = static fn (string $name, array $names): ActionGroup => ActionGroup::make(array_values($actions->only($names)->all()))->label(__('order_ops.service.groups.'.$name))->button()->color('gray');
        $steps = array_keys(self::STEPS);
        $talk = ['addNote', 'sendMessage'];

        return [
            $group('steps', $steps),
            $group('talk', $talk),
            $group('case', array_values(array_diff($actions->keys()->all(), $steps, $talk))),
        ];
    }

    /**
     * @return list<Action>
     */
    public static function actions(): array
    {
        $actions = [];

        foreach (self::STEPS as $name => [$from, $to, $needsNote]) {
            $actions[] = Action::make($name)
                ->label(__('admin.service.actions.'.Str::snake($name)))
                ->requiresConfirmation(in_array($name, self::CONFIRMED_STEPS, true))
                ->visible(static fn (ServiceRequest $record): bool => self::mayAct($record) && in_array($record->status, $from, true))
                // An on-site visit is offered only inside the service area (IAD-73); outside it a part or the workshop is suggested.
                ->disabled(static fn (ServiceRequest $record): bool => $name === 'scheduleAppointment' && ! self::visitPossible($record))
                ->tooltip(static fn (ServiceRequest $record): ?string => $name === 'scheduleAppointment' && ! self::visitPossible($record) ? (string) __('service_admin.outside_area') : null)
                ->schema([...($needsNote ? [Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)] : []), ...self::linkFields($to)])
                ->action(static function (ServiceRequest $record, array $data) use ($to, $needsNote): void {
                    $actor = self::actor($record);
                    self::guardVisit($to, $record);
                    self::run(static function () use ($record, $data, $to, $needsNote, $actor): void {
                        $note = trim(($needsNote ? (string) $data['note'] : '').' '.($data['outside_reason'] ?? ''));
                        app(ServiceRequestWorkflow::class)->moveWithLinks($record->public_id, $to, $actor->id, $note === '' ? null : $note,
                            filled($data['appointment_id'] ?? null) ? (int) $data['appointment_id'] : null, filled($data['part_order_id'] ?? null) ? (int) $data['part_order_id'] : null);
                    });
                });
        }

        $actions[] = Action::make('assign')
            ->label(__('service_admin.assign'))
            ->visible(static fn (ServiceRequest $record): bool => self::mayAct($record) && $record->status !== 'closed')
            ->schema([Select::make('assignee')->label(__('service_admin.assignee'))->placeholder(__('service_admin.unassigned'))->searchable()
                ->default(static fn (ServiceRequest $record): ?int => $record->assigned_user_id)
                ->options(static fn (): array => app(StaffAlerts::class)->recipientsOf('Update:ServiceRequest')->reject(static fn (User $user): bool => $user->is_protected)->pluck('name', 'id')->all())])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);
                $assignee = filled($data['assignee'] ?? null) ? User::query()->listable()->findOrFail((int) $data['assignee']) : null;
                abort_if($assignee instanceof User && ! $assignee->can('update', $record), 403);
                self::run(static fn () => app(ServiceRequestWorkflow::class)->assign($record->public_id, $assignee, $actor));
            });

        $actions[] = Action::make('addNote')
            ->label(__('admin.service.actions.add_note'))
            ->visible(static fn (ServiceRequest $record): bool => self::mayAct($record))
            ->schema([Textarea::make('body')->label(__('admin.service.internal_note'))->required()->maxLength(2000)])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);
                self::run(static fn () => app(ServiceRequestWorkflow::class)->addInternalNote($record->public_id, (string) $data['body'], $actor->id));
            });

        $actions[] = Action::make('sendMessage')
            ->label(__('admin.service.actions.send_message'))
            ->visible(static fn (ServiceRequest $record): bool => self::mayAct($record) && $record->status !== 'closed')
            ->schema([Textarea::make('body')->label(__('admin.service.customer_message'))->required()->maxLength(2000)])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);
                self::run(static fn () => app(ServiceRequestWorkflow::class)->addMessage($record->public_id, (string) $data['body'], $actor->id, false));
            });

        $actions[] = Action::make('decideWarranty')
            ->label(__('admin.service.actions.decide_warranty'))
            ->visible(static fn (ServiceRequest $record): bool => self::mayAct($record) && in_array($record->status, ServiceRequestWorkflow::WARRANTY_DECIDABLE, true))
            ->schema([Select::make('result')->label(__('admin.service.warranty'))->required()->options(collect(ServiceRequestWorkflow::WARRANTY_RESULTS)->mapWithKeys(static fn (string $result): array => [$result => (string) __('admin.service.results.'.$result)])->all())])
            ->action(static function (ServiceRequest $record, array $data): void {
                $actor = self::actor($record);
                self::run(static function () use ($record, $data, $actor): void {
                    app(ServiceRequestWorkflow::class)->decideWarranty($record->public_id, (string) $data['result'], $actor);
                    Notification::make()->title(__('admin.service.updated'))->success()->send();
                });
            });

        return [...$actions, ...ServiceCaseActions::all()];
    }

    /**
     * A visit outside the service area is refused even when the disabled button is called directly.
     */
    private static function guardVisit(string $to, ServiceRequest $record): void
    {
        abort_if($to === 'appointment_scheduled' && ! self::visitPossible($record), 403);
    }

    private static function visitPossible(ServiceRequest $record): bool
    {
        return app(OrderServiceArea::class)->covered($record->order_id) !== null;
    }

    /**
     * The visit of an appointment step and the spare-part order of a part step are picked while the request moves; both stay optional.
     *
     * @return list<Select|Textarea>
     */
    private static function linkFields(string $to): array
    {
        if ($to === 'appointment_scheduled') {
            return [Select::make('appointment_id')->label(__('admin.service.appointment'))->helperText(__('admin.service.appointment_help'))->searchable()
                ->options(static fn (?ServiceRequest $record): array => $record instanceof ServiceRequest ? DB::table('appointments')->where('kind', 'service_visit')->where('order_id', $record->order_id)->orderByDesc('id')->get(['id', 'scheduled_start_at', 'status'])
                    ->mapWithKeys(static fn (object $row): array => [(int) $row->id => ServiceVisitLabel::of($row)])->all() : []), self::outsideReason('appointment_id')];
        }

        if ($to === 'part_shipped') {
            return [Select::make('part_order_id')->label(__('admin.service.part_order'))->searchable()
                ->options(static fn (?ServiceRequest $record): array => ! $record instanceof ServiceRequest || $record->user_id === null ? [] : DB::table('orders')->where('user_id', $record->user_id)->where('id', '<>', $record->order_id)->where('status', '<>', OrderStatus::Cancelled->value)->orderByDesc('id')->limit(50)->pluck('order_number', 'id')->map(strval(...))->all()), self::outsideReason('part_order_id')];
        }

        return [];
    }

    /**
     * The step either names the visit or part order it rests on, or says why the work happened outside the system.
     */
    private static function outsideReason(string $link): Textarea
    {
        return Textarea::make('outside_reason')->label(__('queue_hints.outside_reason'))->helperText(__('queue_hints.outside_reason_help'))->maxLength(500)
            ->requiredWithout($link);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceRequests::route('/'),
            'view' => ViewServiceRequest::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.service_request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.service.title');
    }

    /**
     * Status moves, messages and internal notes, oldest first.
     *
     * @return list<array{kind: string, text: string, when: string}>
     */
    private static function timeline(ServiceRequest $record): array
    {
        $rows = Activity::query()->where('log_name', 'service_request')->where('subject_type', 'service_request')->where('subject_id', $record->id)->orderBy('id')->get();
        $names = DB::table('users')->whereIn('id', $rows->pluck('causer_id')->filter()->unique()->all())->pluck('name', 'id');

        return array_values($rows
            ->map(static function (Activity $row) use ($names): array {
                $kind = (string) str((string) $row->description)->after('service_request.');

                return [
                    'kind' => __('admin.service.kinds.'.$kind).($kind === 'note' ? ' · '.__('service_timeline.hidden_from_customer') : ''),
                    // Who wrote the line: the customer, the named staff member, or the shop's own automation.
                    'author' => match (true) {
                        $row->properties?->get('from') === 'customer' => (string) __('service_timeline.customer'),
                        $row->causer_id === null => (string) __('service_timeline.system'),
                        default => (string) ($names[$row->causer_id] ?? __('service_timeline.system')),
                    },
                    'text' => $kind === 'status_changed' ? (string) __('customer.service.statuses.'.$row->properties?->get('to', 'submitted')) : (string) $row->properties?->get('body', ''),
                    'when' => $row->created_at === null ? '' : app(ShopClock::class)->panelDateTime($row->created_at),
                ];
            })->all());
    }

    private static function mayAct(ServiceRequest $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('update', $record);
    }

    private static function actor(ServiceRequest $record): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        return $user;
    }

    /**
     * @param  callable(): mixed  $step
     */
    private static function run(callable $step): void
    {
        try {
            $step();
        } catch (ServiceRequestException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('admin.service.updated'))->success()->send();
    }
}
