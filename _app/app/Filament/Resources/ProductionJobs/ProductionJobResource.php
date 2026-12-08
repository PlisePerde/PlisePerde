<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs;

use App\Enums\ProductionJobStatus;
use App\Exceptions\Production\ProductionJobException;
use App\Filament\Resources\ProductionJobs\Actions\BulkMoveActions;
use App\Filament\Resources\ProductionJobs\Actions\WorkshopActions;
use App\Filament\Resources\ProductionJobs\Pages\ListProductionJobs;
use App\Filament\Resources\ProductionJobs\Pages\ViewProductionJob;
use App\Filament\Resources\ProductionJobs\Schemas\TransitionFields;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Localization\ScaledDecimal;
use App\Services\Production\DeliveryRisk;
use App\Services\Production\JobRecord;
use App\Services\Production\ProductionJobCancellation;
use App\Services\Production\ProductionJobs;
use App\Services\Production\QcPhotos;
use App\Services\Uploads\TemporaryUploadPath;
use App\Settings\ProductionSettings;
use App\Settings\SecuritySettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Workshop view of production jobs: anonymous and price-free by construction (ROL-02, ROL-03). Nothing here reads a
 * customer or an amount. Every transition action re-checks its permission inside the action (visibility is not authorization).
 */
final class ProductionJobResource extends Resource
{
    private const string PHOTO_DIRECTORY = 'production-qc/tmp';

    /**
     * action name => [from statuses, target status, needs a note]; ProductionJobStatus::moves() stays the rule, this only names the buttons.
     *
     * @return array<string, array{0: list<ProductionJobStatus>, 1: ProductionJobStatus, 2: bool}>
     */
    private static function actionMap(): array
    {
        return [
            'start' => [[ProductionJobStatus::Queued, ProductionJobStatus::Scheduled, ProductionJobStatus::Rework], ProductionJobStatus::InProgress, false],
            'finish' => [[ProductionJobStatus::InProgress], ProductionJobStatus::Done, false],
            'passQuality' => [[ProductionJobStatus::Done], ProductionJobStatus::QcPassed, false],
            'rework' => [[ProductionJobStatus::Done], ProductionJobStatus::Rework, true],
            'cancel' => [[ProductionJobStatus::Queued, ProductionJobStatus::Scheduled, ProductionJobStatus::InProgress], ProductionJobStatus::Cancelled, true],
        ];
    }

    #[\Override]
    protected static ?string $model = ProductionJob::class;

    #[\Override]
    protected static ?string $slug = 'production-job';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number_label')->label(__('admin.orders.number'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'production_jobs.order_id', 'orders', 'order_number', $search)),
                TextColumn::make('product_label')->label(__('admin.orders.product'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'production_jobs.order_item_id', 'order_items', 'product_title_snapshot', $search)),
                TextColumn::make('size')->label(__('admin.orders.size'))->state(static fn (ProductionJob $record): string => self::size($record)),
                TextColumn::make('capacity_units')->label(__('admin.orders.quantity')),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()
                    ->color(static fn (ProductionJobStatus $state): string => match ($state) {
                        ProductionJobStatus::Done, ProductionJobStatus::QcPassed => 'success',
                        ProductionJobStatus::Rework, ProductionJobStatus::Cancelled => 'danger',
                        ProductionJobStatus::InProgress => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('scheduled_date')->label(__('admin.production.scheduled'))->date()->sortable(),
                TextColumn::make('sheet_printed_at')->label(__('order_ops.sheet_prints.column'))->dateTime()->placeholder((string) __('order_ops.sheet_prints.never'))
                    ->description(static fn (ProductionJob $record): ?string => $record->getAttribute('sheet_printed_by') === null ? null : (string) $record->getAttribute('sheet_printed_by')),
                IconColumn::make('is_priority')->label(__('admin_operations.production.priority'))->boolean()->trueIcon(Heroicon::OutlinedFlag)->falseIcon(Heroicon::OutlinedMinus),
                IconColumn::make('needs_replanning')->label(__('admin_operations.production.needs_replanning'))->boolean()->trueIcon(Heroicon::OutlinedExclamationTriangle)->trueColor('warning')->falseIcon(Heroicon::OutlinedMinus),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->select('production_jobs.*')->addSelect([
                'order_number_label' => RowLookup::value('orders', 'order_number', 'production_jobs', 'order_id'),
                'product_label' => RowLookup::value('order_items', 'product_title_snapshot', 'production_jobs', 'order_item_id'),
                'sheet_printed_at' => DB::table('cut_sheet_prints')->selectRaw('max(printed_at)')->whereColumn('cut_sheet_prints.production_job_id', 'production_jobs.id'),
                'sheet_printed_by' => DB::table('cut_sheet_prints as p')->join('users as u', 'u.id', '=', 'p.printed_by_user_id')->select('u.name')->whereColumn('p.production_job_id', 'production_jobs.id')->orderByDesc('p.printed_at')->limit(1),
            ]))
            // Jobs staff gave priority come first (URT-26), then by planned day: jobs still without one first (they need planning),
            // then the earliest day; the oldest job wins a tie.
            ->defaultSort(static fn (Builder $query): Builder => $query->orderByDesc('production_jobs.is_priority')->orderBy('production_jobs.scheduled_date')->orderBy('production_jobs.id'))
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(ProductionJobStatus::class)),
                TernaryFilter::make('needs_replanning')->label(__('admin_operations.production.needs_replanning')),
                Filter::make('scheduled_on')->label(__('order_ops.schedule.on_day'))
                    ->schema([DatePicker::make('date')->label(__('order_ops.schedule.on_day'))])
                    ->query(static fn (Builder $query, array $data): Builder => $query->when($data['date'] ?? null, static fn (Builder $jobs, string $date): Builder => $jobs->whereDate('production_jobs.scheduled_date', $date)))
                    ->indicateUsing(static fn (array $data): ?string => filled($data['date'] ?? null) ? __('order_ops.schedule.on_day').': '.CarbonImmutable::parse((string) $data['date'])->format(config()->string('regional.date_format')) : null),
                // Orders whose current plan ends after the promised delivery date (URT-27).
                Filter::make('late')->label(__('admin_operations.production.late'))->toggle()
                    ->query(static fn (Builder $query): Builder => $query->whereIn('production_jobs.order_id', app(DeliveryRisk::class)->lateOrderIds())),
            ])
            ->recordActions(self::rowActions())
            ->toolbarActions([BulkActionGroup::make([
                ...BulkMoveActions::all(),
            ])]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.production.title'))->columns(3)->schema([
                TextEntry::make('order')->label(__('admin.orders.number'))->state(static fn (ProductionJob $record): string => (string) DB::table('orders')->where('id', $record->order_id)->value('order_number')),
                TextEntry::make('status')->label(__('admin_common.status'))->badge(),
                TextEntry::make('size')->label(__('admin.orders.size'))->state(static fn (ProductionJob $record): string => self::size($record)),
                TextEntry::make('product')->label(__('admin.orders.product'))->state(static fn (ProductionJob $record): string => (string) DB::table('order_items')->where('id', $record->order_item_id)->value('product_title_snapshot')),
                TextEntry::make('quantity')->label(__('admin.orders.quantity'))->state(static fn (ProductionJob $record): int => (int) DB::table('order_items')->where('id', $record->order_item_id)->value('quantity')),
                TextEntry::make('scheduled_date')->label(__('job_record.planned_day'))->date()->placeholder('—'),
                TextEntry::make('warnings')->label(__('job_record.warnings'))->badge()->color('warning')->placeholder('—')
                    ->state(static fn (ProductionJob $record): array => array_values(array_filter([
                        (bool) $record->getAttribute('is_priority') ? (string) __('job_record.priority') : null,
                        (bool) $record->getAttribute('needs_replanning') ? (string) __('admin_operations.production.needs_replanning') : null,
                    ]))),
                TextEntry::make('failed_checks')->label(__('job_record.failed_checks'))->listWithLineBreaks()->placeholder('—')->columnSpan(2)
                    ->state(static fn (ProductionJob $record): array => app(JobRecord::class)->failedChecks($record->id)),
            ]),
            Section::make(__('admin.production.cut_sheet'))->schema([
                RepeatableEntry::make('outputs')->hiddenLabel()->contained(false)->columns(2)
                    ->state(static fn (ProductionJob $record): array => self::outputRows($record))
                    ->schema([
                        TextEntry::make('label')->label(__('admin.production.output')),
                        TextEntry::make('value')->label(__('admin.production.value')),
                    ]),
            ]),
            Section::make(__('job_materials.section'))->schema([
                RepeatableEntry::make('materials')->hiddenLabel()->contained(false)->columns(2)
                    ->state(static fn (ProductionJob $record): array => self::materialRows($record))
                    ->schema([
                        TextEntry::make('code')->label(__('job_materials.code')),
                        TextEntry::make('quantity')->label(__('job_materials.quantity')),
                    ]),
            ]),
            Section::make(__('job_record.history'))->schema([
                RepeatableEntry::make('event_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(100)
                    ->state(static fn (ProductionJob $record): array => app(JobRecord::class)->events($record->id))
                    ->schema([
                        TextEntry::make('at')->label(__('order_infolist.when')),
                        TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => ProductionJobStatus::tryFrom($state)?->getLabel() ?? $state),
                        TextEntry::make('actor')->label(__('stock_origin.actor')),
                        TextEntry::make('note')->label(__('admin.orders.note')),
                    ]),
            ]),
        ]);
    }

    /**
     * The material reserved for the job's line: code and quantity only, never a price or a supplier (ROL-02).
     *
     * @return list<array{code: string, quantity: string}>
     */
    private static function materialRows(ProductionJob $record): array
    {
        $rows = DB::table('inventory_reservations')
            ->join('inventory_levels', 'inventory_levels.id', '=', 'inventory_reservations.inventory_level_id')
            ->join('materials', 'materials.id', '=', 'inventory_levels.material_id')
            ->where('inventory_reservations.order_item_id', $record->order_item_id)
            ->orderBy('materials.code_key')
            ->get(['materials.code_key', 'materials.unit', DB::raw('inventory_reservations.quantity - inventory_reservations.released_qty as qty')])
            ->map(static fn (object $row): array => ['code' => (string) $row->code_key, 'quantity' => MaterialQuantity::format((int) $row->qty, (string) $row->unit)])
            ->all();

        return array_values($rows);
    }

    /**
     * The cut sheet outputs as plain label/value rows, so the list entries read their own keys and nothing else.
     *
     * @return list<array{label: string, value: string}>
     */
    private static function outputRows(ProductionJob $record): array
    {
        $outputs = $record->cut_sheet_snapshot['outputs'] ?? [];

        return array_values(array_map(static fn (array $output): array => [
            'label' => (string) ($output['label'] ?? $output['key'] ?? ''),
            'value' => is_scalar($output['value'] ?? null) ? (string) $output['value'] : (string) json_encode($output['value'] ?? '', JSON_UNESCAPED_UNICODE),
        ], array_filter((array) $outputs, is_array(...))));
    }

    /**
     * The next step stays a button of its own; sending back and cancelling are one menu away (AS-06).
     *
     * @return array<Action|ActionGroup>
     */
    private static function rowActions(): array
    {
        $forward = [];
        $back = [];

        foreach (self::transitionActions() as $action) {
            if (in_array($action->getName(), ['rework', 'cancel'], true)) {
                $back[] = $action;
            } else {
                $forward[] = $action->size(Size::Large);
            }
        }

        return [...$forward, ActionGroup::make($back)];
    }

    /**
     * @return list<Action>
     */
    public static function transitionActions(): array
    {
        $actions = [];

        foreach (self::actionMap() as $name => [$from, $to, $needsNote]) {
            $actions[] = Action::make($name)
                ->label(__('admin.production.actions.'.Str::snake($name)))
                ->requiresConfirmation()
                ->color(in_array($name, ['rework', 'cancel'], true) ? 'danger' : 'primary')
                ->visible(static function (ProductionJob $record) use ($from): bool {
                    $user = Auth::user();

                    return $user instanceof User && in_array($record->status, $from, true) && $user->can('change_order_status') && $user->can('update', $record);
                })
                ->schema(static fn (ProductionJob $record): array => self::schemaFor($name, $needsNote, $record))
                ->action(static function (ProductionJob $record, array $data, Action $action) use ($name, $from, $to, $needsNote): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $actor->can('change_order_status') && $actor->can('update', $record), 403);
                    $current = ProductionJobStatus::tryFrom((string) DB::table('production_jobs')->where('id', $record->id)->value('status'));
                    abort_if($name === 'cancel' && ! app(ProductionJobCancellation::class)->isAllowed($current, $actor), 403);

                    try {
                        if (! in_array($current, $from, true)) {
                            throw ProductionJobException::notAllowed((string) $current?->value, $to->value);
                        }

                        $mixedLots = app(QcPhotos::class)->together($record->public_id, self::uploaded((array) ($data['photos'] ?? [])), $actor->id,
                            static fn (): array => app(ProductionJobs::class)->move($record->public_id, $to->value, $actor->id, $needsNote ? (string) $data['note'] : null, self::millimetres($data['measured_width'] ?? null), self::millimetres($data['measured_height'] ?? null),
                                array_map(intval(...), array_filter((array) ($data['cut'] ?? []), is_numeric(...))), array_values(array_map(intval(...), (array) ($data['checks'] ?? [])))));
                    } catch (ProductionJobException $exception) {
                        self::refused($exception, $action);

                        return;
                    }

                    self::forgetUploads((array) ($data['photos'] ?? []));

                    Notification::make()->title(__('admin.production.updated'))->success()->send();

                    // Two lots of one fabric in one order can differ in shade (STK-33).
                    if ($mixedLots !== []) {
                        Notification::make()->title(__('admin_operations.production.mixed_lots', ['materials' => implode(', ', $mixedLots)]))->warning()->persistent()->send();
                    }
                });
        }

        $actions[] = Action::make('qcPhoto')
            ->label(__('admin.production.actions.qc_photo'))
            ->visible(static function (ProductionJob $record): bool {
                $user = Auth::user();

                return $user instanceof User && $record->status === ProductionJobStatus::Done && $user->can('change_order_status') && $user->can('update', $record);
            })
            ->schema([self::photoField(true)])
            ->action(static function (ProductionJob $record, array $data, Action $action): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('change_order_status') && $actor->can('update', $record), 403);

                try {
                    app(QcPhotos::class)->together($record->public_id, self::uploaded((array) $data['photos']), $actor->id, static fn (): bool => true);
                } catch (ProductionJobException $exception) {
                    self::refused($exception, $action);

                    return;
                }

                self::forgetUploads((array) $data['photos']);

                Notification::make()->title(__('admin.production.photo_added'))->success()->send();
            });

        return [...$actions, ...WorkshopActions::all()];
    }

    /**
     * @return list<mixed>
     */
    private static function schemaFor(string $name, bool $needsNote, ProductionJob $record): array
    {
        $fields = $needsNote ? [Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)] : [];

        if ($name === 'start') {
            $fields = [...$fields, ...TransitionFields::missingRecipeNotice($record), ...TransitionFields::cutQuantities($record)];
        }

        if (in_array($name, ['passQuality', 'rework'], true)) {
            $fields = [...$fields, ...TransitionFields::checklist($record)];
        }

        if ($name === 'rework') {
            $fields[] = self::photoField(app(ProductionSettings::class)->qc_photo_required);
        }

        if ($name === 'passQuality') {
            $hint = (string) __('admin_operations.production.tolerance_hint', ['mm' => app(ProductionJobs::class)->toleranceMm($record->order_item_id)]);
            $fields[] = TextInput::make('measured_width')->label(__('admin.production.measured_width'))->helperText($hint)->integer()->minValue(1)->requiredWith('measured_height');
            $fields[] = TextInput::make('measured_height')->label(__('admin.production.measured_height'))->integer()->minValue(1)->requiredWith('measured_width');
        }

        return $fields;
    }

    private static function photoField(bool $required): FileUpload
    {
        return FileUpload::make('photos')->label(__('admin.production.qc_photos'))->required($required)->multiple()->image()->disk('local')->directory(self::PHOTO_DIRECTORY)->visibility('private')->maxFiles(config()->integer('uploads.work_photo_max_files'))->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes());
    }

    /**
     * @param  array<int, mixed>  $files  temporary upload paths on the private disk
     * @return list<string> the bytes of the uploaded files
     */
    private static function uploaded(array $files): array
    {
        return array_values(array_map(static fn (mixed $path): string => (string) Storage::disk('local')->get(TemporaryUploadPath::within($path, self::PHOTO_DIRECTORY)), $files));
    }

    /**
     * Says why and keeps the window open with what was typed.
     */
    private static function refused(ProductionJobException $exception, Action $action): void
    {
        Notification::make()->title($exception->userMessage())->danger()->send();
        $action->halt();
    }

    /**
     * @param  array<int, mixed>  $files  temporary upload paths on the private disk
     */
    private static function forgetUploads(array $files): void
    {
        foreach ($files as $path) {
            Storage::disk('local')->delete(TemporaryUploadPath::within($path, self::PHOTO_DIRECTORY));
        }
    }

    private static function millimetres(mixed $value): ?int
    {
        return is_int($value) || is_float($value) || is_string($value) ? ScaledDecimal::parse(ScaledDecimal::text($value), 0) : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductionJobs::route('/'),
            'view' => ViewProductionJob::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.production_job');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.production.title');
    }

    private static function size(ProductionJob $job): string
    {
        $sheet = $job->cut_sheet_snapshot;

        return isset($sheet['width_mm'], $sheet['height_mm']) ? $sheet['width_mm'].' × '.$sheet['height_mm'].' mm' : '—';
    }
}
