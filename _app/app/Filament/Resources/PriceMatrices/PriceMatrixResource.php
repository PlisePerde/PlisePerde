<?php

declare(strict_types=1);

namespace App\Filament\Resources\PriceMatrices;

use App\Enums\PriceMatrixStatus;
use App\Enums\PricingStrategy;
use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Filament\Resources\PriceMatrices\Pages\ListPriceMatrices;
use App\Filament\Resources\PriceMatrices\Pages\ViewPriceMatrix;
use App\Filament\Resources\PriceMatrices\RelationManagers\CellsRelationManager;
use App\Filament\Schemas\FormLayout;
use App\Filament\Support\CatalogOptions;
use App\Jobs\ImportPriceTableFile;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Pricing\PriceEntry;
use App\Services\Pricing\PriceImportProblems;
use App\Services\Pricing\PriceMatrixActivator;
use App\Services\Pricing\PriceMatrixArchiver;
use App\Services\Pricing\PriceMatrixDiff;
use App\Services\Pricing\PriceTableCells;
use App\Services\Pricing\PriceTableDraft;
use App\Services\Pricing\PriceTableTemplate;
use App\Services\Uploads\TemporaryUploadPath;
use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;

/**
 * Price tables at /admin/price-table/ (docs/06-panels/blueprints/admin-price-table.md): a pasted table becomes a new draft version,
 * is checked in full before anything is written, and is put in force by a separate confirmed action; the old version stays as an
 * archive. Writing needs the edit_prices permission, checked again on the server.
 */
final class PriceMatrixResource extends Resource
{
    #[\Override]
    protected static ?string $model = PriceMatrix::class;

    #[\Override]
    protected static ?string $slug = 'price-table';

    private const string UPLOAD_DISK = 'local';

    private const string UPLOAD_DIRECTORY = 'price-tables/tmp';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('product.translations')->withCount('cells'))
            ->columns([
                TextColumn::make('product')->label(__('admin.price_table.product'))->state(static fn (PriceMatrix $record): string => (string) ($record->product?->translated('name', app()->getLocale()) ?? $record->code_key)),
                TextColumn::make('name')->label(__('admin.price_table.name'))->searchable(),
                TextColumn::make('code_key')->label(__('admin.price_table.code')),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (PriceMatrixStatus $state): string => (string) __('admin.price_table.statuses.'.$state->value)),
                TextColumn::make('cells_count')->label(__('admin.price_table.cells')),
                TextColumn::make('imported_at')->label(__('admin.price_table.imported_at'))->dateTime()->placeholder('—'),
                TextColumn::make('activate_at')->label(__('price_activation_schedule.planned'))->dateTime(timezone: static fn (): string => app(GeneralSettings::class)->timezone)->placeholder('—')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(collect(PriceMatrixStatus::cases())->mapWithKeys(static fn (PriceMatrixStatus $status): array => [$status->value => (string) __('admin.price_table.statuses.'.$status->value)])->all()),
                SelectFilter::make('product_id')->label(__('admin.price_table.product'))->searchable()->options(static fn (): array => self::searchMatrixProducts(''))->getSearchResultsUsing(static fn (string $search): array => self::searchMatrixProducts($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value)),
            ])
            ->recordActions([ViewAction::make(), ...self::recordActions()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.details'), [
                TextEntry::make('product')->label(__('admin.price_table.product'))->state(static fn (PriceMatrix $record): string => (string) ($record->product?->translated('name', app()->getLocale()) ?? $record->code_key)),
                TextEntry::make('name')->label(__('admin.price_table.name')),
                TextEntry::make('code_key')->label(__('admin.price_table.code')),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (PriceMatrixStatus $state): string => (string) __('admin.price_table.statuses.'.$state->value)),
                TextEntry::make('source_file_name')->label(__('admin.price_table.source'))->placeholder('—'),
                TextEntry::make('activate_at')->label(__('price_activation_schedule.planned'))->placeholder('—')
                    ->state(static fn (PriceMatrix $record): ?string => $record->activate_at === null ? null : app(ShopClock::class)->panelDateTime($record->activate_at))
                    ->visible(static fn (PriceMatrix $record): bool => $record->status === PriceMatrixStatus::Draft),
                TextEntry::make('activation')->label(__('order_ops.price_table.activated'))->placeholder('—')->state(static fn (PriceMatrix $record): ?string => PriceTableReading::activation($record)),
                TextEntry::make('importer')->label(__('admin.price_table.imported_by'))->state(static fn (PriceMatrix $record): string => (string) (User::query()->whereKey($record->imported_by_user_id)->value('name') ?? '—')),
            ]),
            ...$schema->getRecord() instanceof PriceMatrix ? [PriceTableReading::grid($schema->getRecord())] : [],
        ]);
    }

    /**
     * @return array<Action>
     */
    public static function headerActions(): array
    {
        return [
            Action::make('template')->label(__('price_table_import.template'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->visible(static fn (): bool => self::mayEdit())
                ->action(static function () {
                    abort_unless(self::mayEdit(), 403);

                    return response()->streamDownload(static function (): void {
                        echo app(PriceTableTemplate::class)->csv();
                    }, 'price-table-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
            Action::make('import')->label(__('admin.price_table.import'))->icon(Heroicon::OutlinedArrowUpTray)->visible(static fn (): bool => self::mayEdit())
                ->schema([
                    Select::make('product')->label(__('admin.price_table.product'))->required()->searchable()->noSearchResultsMessage(__('admin.price_table.no_matrix_product'))->options(static fn (): array => self::searchMatrixProducts(''))->getSearchResultsUsing(static fn (string $search): array => self::searchMatrixProducts($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value)),
                    ...self::importFields(),
                ])
                ->action(static fn (array $data) => self::import((int) $data['product'], (string) $data['name'], (string) $data['family'], $data)),
        ];
    }

    /**
     * @return array<Action>
     */
    public static function recordActions(): array
    {
        return [
            Action::make('newVersion')->label(__('admin.price_table.new_version'))->visible(static fn (PriceMatrix $record): bool => self::mayEdit())
                ->schema(self::importFields())->fillForm(static fn (PriceMatrix $record): array => ['name' => $record->name, 'family' => (string) preg_replace('/-v\d+$/', '', $record->code_key)])
                ->action(static fn (PriceMatrix $record, array $data) => self::import($record->product_id, (string) $data['name'], (string) $data['family'], $data)),
            Action::make('activate')->label(__('admin.price_table.activate'))->color('success')->requiresConfirmation()->modalDescription(static fn (PriceMatrix $record): string => PriceTableReading::activationSummary($record))
                ->visible(static fn (PriceMatrix $record): bool => $record->status === PriceMatrixStatus::Draft && self::mayEdit($record))
                ->action(static fn (PriceMatrix $record) => self::run(static function () use ($record): void {
                    $diff = app(PriceMatrixDiff::class);
                    $summary = $diff->summary($record, $diff->previousOf($record));
                    app(PriceMatrixActivator::class)->activate($record);
                    self::audit('activated', $record, $summary);
                }, $record)),
            ...ScheduleActivationActions::all(self::mayEdit(...)),
            Action::make('copyToDraft')->label(__('order_ops.price_table.copy'))->color('gray')->requiresConfirmation()->modalDescription(__('order_ops.price_table.copy_hint'))
                ->visible(static fn (PriceMatrix $record): bool => self::mayEdit())
                ->action(static fn (PriceMatrix $record) => self::run(static function () use ($record): void {
                    $user = Auth::user();
                    abort_unless($user instanceof User, 403);
                    $family = (string) preg_replace('/-v\d+$/', '', $record->code_key);
                    app(PriceTableDraft::class)->create(Product::query()->findOrFail($record->product_id), $record->name, $family, app(PriceTableCells::class)->listText($record), $user, $record->code_key);
                })),
            Action::make('exportCells')->label(__('order_ops.price_table.export'))->color('gray')->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(static fn (PriceMatrix $record): bool => self::mayEdit())
                ->action(static function (PriceMatrix $record) {
                    abort_unless(self::mayEdit(), 403);
                    self::audit('cells_exported', $record);

                    return response()->streamDownload(static function () use ($record): void {
                        echo app(PriceTableCells::class)->csv($record);
                    }, 'price-table-'.$record->code_key.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
            Action::make('archive')->label(__('admin.price_table.archive'))->color('gray')->requiresConfirmation()
                ->visible(static fn (PriceMatrix $record): bool => app(PriceMatrixArchiver::class)->mayArchive($record) && self::mayEdit($record))
                ->action(static fn (PriceMatrix $record) => self::run(static function () use ($record): void {
                    app(PriceMatrixArchiver::class)->archive($record);
                    self::audit('archived', $record);
                }, $record)),
        ];
    }

    public static function getRelations(): array
    {
        return [CellsRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListPriceMatrices::route('/'), 'view' => ViewPriceMatrix::route('/{record}')];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.price_matrix');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.price_table.title');
    }

    /**
     * @return list<TextInput|Textarea|FileUpload>
     */
    private static function importFields(): array
    {
        return [
            TextInput::make('name')->label(__('admin.price_table.name'))->required()->maxLength(150),
            TextInput::make('family')->label(__('admin.price_table.family'))->required()->maxLength(60)->regex('/^[a-z0-9_]+$/')->helperText(__('admin.price_table.family_hint')),
            FileUpload::make('file')->label(__('price_table_import.file'))->helperText(__('price_table_import.file_hint'))->disk(self::UPLOAD_DISK)->directory(self::UPLOAD_DIRECTORY)->visibility('private')->storeFileNamesIn('source_name')
                ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])->maxSize(config()->integer('uploads.price_table_import_max_kilobytes'))->live(),
            Textarea::make('table')->label(__('admin.price_table.table'))->requiredWithout('file')->rows(10)->helperText(static fn (): string => __('admin.price_table.table_hint').' '.app(PriceEntry::class)->hint())->extraAttributes(['class' => 'tabular-nums']),
        ];
    }

    /**
     * Writing prices needs `edit_prices` plus the table permission: creating a table (import, new version) asks `Create`, changing one
     * that exists (activate, archive) asks `Update` on that very record.
     */
    private static function mayEdit(?PriceMatrix $record = null): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->can('edit_prices')) {
            return false;
        }

        return $record instanceof PriceMatrix ? $user->can('update', $record) : $user->can('create', PriceMatrix::class);
    }

    /**
     * A file is read by a queued job that reports back through a panel notification (SEC-55); pasted text is imported at once.
     *
     * @param  array<string, mixed>  $data  form data: a `file` (xlsx/csv, takes precedence) or a pasted `table`
     */
    private static function import(int $productId, string $name, string $family, array $data): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && self::mayEdit(), 403);
        $file = is_string($data['file'] ?? null) && $data['file'] !== '' ? $data['file'] : null;

        if ($file !== null) {
            $file = TemporaryUploadPath::within($file, self::UPLOAD_DIRECTORY);
            $source = is_string($data['source_name'] ?? null) ? $data['source_name'] : basename($file);
            ImportPriceTableFile::dispatch($user->id, Product::query()->findOrFail($productId)->id, $name, $family, self::UPLOAD_DISK, $file, $source);
            Notification::make()->info()->title(__('price_table_import.queued', ['file' => $source]))->send();

            return;
        }

        self::run(static function () use ($productId, $name, $family, $data, $user): void {
            app(PriceTableDraft::class)->create(Product::query()->findOrFail($productId), $name, $family, (string) ($data['table'] ?? ''), $user, null);
        });
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private static function audit(string $event, PriceMatrix $matrix, array $properties = []): void
    {
        app(AuditLogger::class)->record('pricing', $event, 'Price table '.$event, ['price_matrix' => $matrix->code_key] + $properties, $matrix);
    }

    private static function run(callable $step, ?PriceMatrix $record = null): void
    {
        abort_unless(self::mayEdit($record), 403);

        try {
            $step();
        } catch (PriceMatrixImportException $exception) {
            Notification::make()->danger()->title(__('admin.price_table.rejected'))->body(app(PriceImportProblems::class)->describe($exception, null))->persistent()->send();

            return;
        }

        Notification::make()->success()->title(__('admin_common.done'))->send();
    }

    /**
     * Only products priced by a table can have one.
     *
     * @return array<int, string>
     */
    private static function searchMatrixProducts(string $search): array
    {
        return CatalogOptions::products($search, static fn (QueryBuilder $query): QueryBuilder => $query
            ->where('products.pricing_strategy', PricingStrategy::Matrix->value));
    }
}
