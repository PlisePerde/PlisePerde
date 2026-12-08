<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ListUninvoicedOrders;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\Schemas\InvoiceInfolist;
use App\Filament\Support\PanelMoney;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\WaitingQueue;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Invoicing\InvoiceCancellation;
use App\Services\Invoicing\InvoiceFiles;
use App\Services\Invoicing\InvoiceIssuer;
use App\Services\Invoicing\InvoiceStatusCheck;
use App\Services\Invoicing\ManualInvoiceDate;
use App\Services\Invoicing\ManualInvoiceEntry;
use App\Services\Localization\ShopClock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Legal invoice and e-archive documents (docs/06-panels/blueprints/admin-invoice.md). Documents are cut at the integrator;
 * the panel shows their state and stored PDF, retries a failed one, asks the integrator for the state and records a manually
 * cut number with its PDF while no driver exists (docs/06-panels/blueprints/admin-e-invoice-connection.md).
 */
final class InvoiceResource extends Resource implements WaitingQueue
{
    #[\Override]
    protected static ?string $model = Invoice::class;

    #[\Override]
    protected static ?string $slug = 'invoice';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('document_number')->label(__('admin.invoices.number'))->searchable()->placeholder('—'),
                TextColumn::make('order')->label(__('admin.orders.number'))->state(static fn (Invoice $record): string => (string) $record->getAttribute('order_number'))
                    ->url(static fn (Invoice $record): ?string => InvoiceLinks::order($record->order_id))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'order_id', 'orders', 'order_number', $search)),
                InvoiceListTools::recipientColumn(),
                TextColumn::make('kind')->label(__('admin.invoices.kind'))->formatStateUsing(static fn (string $state): string => (string) __('admin.invoices.kinds.'.$state)),
                TextColumn::make('document_type')->label(__('admin.invoices.type'))->formatStateUsing(static fn (string $state): string => (string) __('admin.invoices.types.'.$state)),
                TextColumn::make('total')->label(__('admin.orders.total'))->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('total_minor', $direction === 'desc' ? 'desc' : 'asc'))->state(static fn (Invoice $record): string => PanelMoney::format($record->total_minor, $record->currency_code))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.invoices.statuses.'.$state)),
                IconColumn::make('pdf')->label(__('e_invoice.invoice.pdf'))->boolean()->state(static fn (Invoice $record): bool => $record->pdf_path !== null),
                TextColumn::make('last_error')->label(__('admin.invoices.error'))->limit(60)->tooltip(static fn (Invoice $record): ?string => $record->last_error)->placeholder('—'),
                TextColumn::make('issued_at')->label(__('admin.invoices.issued'))->dateTime()->sortable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['order_number' => DB::table('orders')->select('order_number')->whereColumn('orders.id', 'invoices.order_id')->limit(1)]))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(collect(InvoiceStatus::cases())->mapWithKeys(static fn (InvoiceStatus $status): array => [$status->value => (string) __('admin.invoices.statuses.'.$status->value)])->all()),
                SelectFilter::make('kind')->label(__('admin.invoices.kind'))->options(self::distinctOptions('kind', 'admin.invoices.kinds')),
                SelectFilter::make('document_type')->label(__('admin.invoices.type'))->options(self::distinctOptions('document_type', 'admin.invoices.types')),
                Filter::make('period')->label(__('admin_queue_tables.period'))
                    ->schema([DatePicker::make('from')->label(__('admin_queue_tables.from')), DatePicker::make('until')->label(__('admin_queue_tables.until'))])
                    ->query(static fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, static fn (Builder $q, string $date): Builder => $q->whereDate('issued_at', '>=', $date))
                        ->when($data['until'] ?? null, static fn (Builder $q, string $date): Builder => $q->whereDate('issued_at', '<=', $date)))
                    ->indicateUsing(static fn (array $data): array => array_values(array_filter([
                        filled($data['from'] ?? null) ? __('admin_queue_tables.from').': '.$data['from'] : null,
                        filled($data['until'] ?? null) ? __('admin_queue_tables.until').': '.$data['until'] : null,
                    ]))),
            ])
            ->recordActions([ViewAction::make(), ActionGroup::make(self::documentActions())])
            ->toolbarActions(InvoiceListTools::bulkActions());
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceInfolist::configure($schema);
    }

    /**
     * The steps on one document, used by the list and by its own page; each checks the permission again when it runs.
     *
     * @return list<Action>
     */
    public static function documentActions(): array
    {
        return [self::retryAction(), self::manualAction(), self::downloadAction(), InvoiceListTools::resendAction(), self::statusAction(), self::cancelledAction(), InvoiceReissueAction::make()];
    }

    /**
     * The count of documents that failed at the integrator, so staff notice a stuck invoice without opening the list.
     */
    public static function getNavigationBadge(): ?string
    {
        $failed = self::waitingQuery()->count();

        return $failed > 0 ? (string) $failed : null;
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<Invoice>
     */
    public static function waitingQuery(): Builder
    {
        return Invoice::query()->where('status', InvoiceStatus::Failed->value);
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    /**
     * @return array<string, string>
     */
    private static function distinctOptions(string $column, string $translationPrefix): array
    {
        // The values change only when a new kind of document first appears, so the list is kept for a few minutes.
        $values = Cache::remember('invoices:filter-choices:'.$column, now()->addMinutes(config()->integer('panel_limits.invoices.filter_choice_minutes')), static fn (): array => Invoice::query()->distinct()->orderBy($column)->pluck($column)->all());

        return collect($values)->mapWithKeys(static fn (string $value): array => [$value => (string) __($translationPrefix.'.'.$value)])->all();
    }

    public static function getPages(): array
    {
        return ['index' => ListInvoices::route('/'), 'uninvoiced' => ListUninvoicedOrders::route('/uninvoiced'), 'view' => ViewInvoice::route('/{record}')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.invoice');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.invoices.title');
    }

    private static function retryAction(): Action
    {
        return Action::make('retry')
            ->label(__('admin.invoices.retry'))
            ->visible(static fn (Invoice $record): bool => InvoiceListTools::retryable($record) && self::may($record))
            ->action(static function (Invoice $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::may($record), 403);
                app(AuditLogger::class)->record('invoice', 'retried', 'Invoice issuing retried', [], $record, $actor);

                try {
                    app(InvoiceIssuer::class)->process($record->public_id);
                    Notification::make()->title(__('admin.invoices.updated'))->success()->send();
                } catch (InvoiceException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();
                }
            });
    }

    private static function manualAction(): Action
    {
        return Action::make('markIssued')
            ->label(__('admin.invoices.mark_issued'))
            ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Pending->value && $record->provider === 'manual' && self::may($record))
            ->schema([
                TextInput::make('document_number')->label(__('admin.invoices.number'))->required()->maxLength(32)->regex('/^[A-Za-z0-9]+(?:[._\/-][A-Za-z0-9]+)*$/')->unique(table: 'invoices', column: 'document_number'),
                DatePicker::make('issued_on')->label(__('admin_invoice_notice.issued_on'))->helperText(__('admin_invoice_notice.issued_on_help'))->required()
                    ->default(static fn (): string => app(ShopClock::class)->today())
                    ->minDate(static fn (Invoice $record): ?string => app(ManualInvoiceDate::class)->earliest($record))
                    ->maxDate(static fn (): string => app(ShopClock::class)->today()),
                FileUpload::make('document')->label(__('e_invoice.invoice.document'))
                    ->disk(config()->string('invoicing.files.disk'))->directory(config()->string('invoicing.files.upload_directory'))->visibility('private')
                    ->acceptedFileTypes(['application/pdf'])->maxSize(config()->integer('invoicing.files.max_upload_kb'))->preventFilePathTampering(),
            ])
            ->action(static function (Invoice $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::may($record), 403);

                try {
                    app(ManualInvoiceEntry::class)->record($record, (string) $data['document_number'], is_string($data['document'] ?? null) ? $data['document'] : null, $actor, app(ManualInvoiceDate::class)->moment((string) $data['issued_on']));
                    Notification::make()->title(__('admin.invoices.updated'))->success()->send();
                } catch (InvoiceException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();
                }
            });
    }

    private static function downloadAction(): Action
    {
        return Action::make('downloadPdf')
            ->label(__('e_invoice.invoice.download'))
            ->visible(static fn (Invoice $record): bool => $record->pdf_path !== null && self::maySee($record))
            ->action(static function (Invoice $record): ?StreamedResponse {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::maySee($record), 403);
                $pdf = app(InvoiceFiles::class)->contents($record);

                if ($pdf === null) {
                    Notification::make()->title(__('e_invoice.invoice.no_file'))->warning()->send();

                    return null;
                }

                app(AuditLogger::class)->record('invoice', 'downloaded', 'Invoice PDF downloaded', [], $record, $actor);

                return response()->streamDownload(static function () use ($pdf): void {
                    echo $pdf;
                }, __('invoice_mail.file', ['number' => (string) $record->document_number]).'.pdf', ['Content-Type' => 'application/pdf']);
            });
    }

    private static function statusAction(): Action
    {
        return Action::make('checkStatus')
            ->label(__('e_invoice.invoice.check_status'))
            ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Issued->value && $record->provider !== 'manual' && $record->provider_document_id !== null && self::may($record))
            ->action(static function (Invoice $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::may($record), 403);
                if (! app(InvoiceStatusCheck::class)->canAsk($record)) {
                    Notification::make()->title(__('admin_invoice_notice.provider_mismatch'))->warning()->send();

                    return;
                }

                try {
                    $status = app(InvoiceStatusCheck::class)->run($record, $actor);
                    $notification = Notification::make()->title(__('e_invoice.invoice.status_result', ['state' => $status->state]))->body($status->detail);
                    ($status->ending() === null ? $notification->info() : $notification->warning()->body(__('admin_invoice_notice.status_cancelled')))->send();
                } catch (InvoiceException|IntegratorBusyException $exception) {
                    Notification::make()->title($exception instanceof InvoiceException ? $exception->userMessage() : (string) __('failures.invoice.generic'))->danger()->send();
                }
            });
    }

    /**
     * The document was cancelled or refused at the integrator or the portal: the record follows, so it can no longer be
     * downloaded and the order is listed as without an invoice again.
     */
    private static function cancelledAction(): Action
    {
        return Action::make('markCancelled')
            ->label(__('admin_invoice_notice.mark_cancelled'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('admin_invoice_notice.mark_cancelled_help'))
            ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Issued->value && self::may($record))
            ->schema([
                DatePicker::make('cancelled_on')->label(__('admin_invoice_notice.cancelled_on'))->required()->maxDate(static fn (): string => app(ShopClock::class)->today()),
                Textarea::make('reason')->label(__('admin_invoice_notice.cancel_reason'))->required()->maxLength(500),
            ])
            ->action(static function (Invoice $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::may($record), 403);
                $done = app(InvoiceCancellation::class)->record($record, substr((string) $data['cancelled_on'], 0, 10), (string) $data['reason'], $actor);

                $notification = Notification::make()->title(__($done ? 'admin_invoice_notice.cancelled' : 'admin_invoice_notice.cancel_refused'));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function maySee(Invoice $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('view', $record);
    }

    private static function may(Invoice $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('update', $record);
    }
}
