<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Schemas\FormLayout;
use App\Filament\Support\ExportPasswordField;
use App\Filament\Widgets\Reports\ReadyExportFilesTableWidget;
use App\Jobs\GenerateAccountingExport;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Reports\AccountingExport as AccountingExportData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV exports for the accountant (docs/06-panels/admin-map.md §2.8 `accounting-export`). Needs `export_data`, which
 * is checked again inside the action; every export is written to the audit log.
 *
 * @property-read Schema $form
 */
final class AccountingExport extends Page
{
    #[\Override]
    protected static ?string $slug = 'accounting-export';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [ReadyExportFilesTableWidget::class];
    }

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('export_data');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.accounting_export.title');
    }

    public function getTitle(): string
    {
        return __('admin.accounting_export.title');
    }

    public function mount(): void
    {
        $this->form->fill(['dataset' => 'orders', 'format' => AccountingExportData::CSV, 'from' => app(ShopClock::class)->now()->startOfMonth()->toDateString(), 'to' => app(ShopClock::class)->now()->toDateString()]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            // What the chosen file holds, by which date and with which orders (CH-04).
            Callout::make(__('admin.accounting_export.title'))->description(fn (): string => (string) __('order_ops.accounting_help.'.(in_array($this->data['dataset'] ?? null, AccountingExportData::DATASETS, true) ? $this->data['dataset'] : 'orders')))->info(),
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('export'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.export'), [
                Select::make('dataset')->label(__('admin.accounting_export.dataset'))->required()->live()->options(static fn (): array => self::datasetOptions()),
                Select::make('format')->label(__('accounting_export.format'))->required()->in(AccountingExportData::FORMATS)->default(AccountingExportData::CSV)->selectablePlaceholder(false)
                    ->options(static fn (): array => array_combine(AccountingExportData::FORMATS, array_map(static fn (string $format): string => (string) __('accounting_export.formats.'.$format), AccountingExportData::FORMATS))),
                // A list of people (name, e-mail, phone) leaves only after the password, as the other personal-data exports do (G-01).
                ExportPasswordField::make()->visible(static fn (Get $get): bool => in_array($get('dataset'), AccountingExportData::PERSONAL_DATASETS, true)),
                DatePicker::make('from')->label(__('admin_reports.filters.from'))->required()->maxDate(app(ShopClock::class)->now())->visible(static fn (Get $get): bool => $get('dataset') !== 'products'),
                DatePicker::make('to')->label(__('admin_reports.filters.to'))->required()->afterOrEqual('from')->maxDate(app(ShopClock::class)->now())->visible(static fn (Get $get): bool => $get('dataset') !== 'products'),
            ]),
        ])->statePath('data');
    }

    /**
     * @return array<string, string>
     */
    private static function datasetOptions(): array
    {
        $user = Auth::user();
        $options = [];

        foreach (AccountingExportData::DATASETS as $dataset) {
            if (in_array($dataset, AccountingExportData::PERSONAL_DATASETS, true) && (! $user instanceof User || ! $user->can('view_personal_data'))) {
                continue;
            }

            $options[$dataset] = __('admin.accounting_export.datasets.'.$dataset);
        }

        return $options;
    }

    public function export(): ?StreamedResponse
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('export_data'), 403);
        $state = $this->form->getState();
        $dataset = (string) $state['dataset'];
        $format = (string) ($state['format'] ?? AccountingExportData::CSV);
        abort_unless(in_array($dataset, AccountingExportData::DATASETS, true) && in_array($format, AccountingExportData::FORMATS, true), 422);
        abort_if(in_array($dataset, AccountingExportData::PERSONAL_DATASETS, true) && ! $actor->can('view_personal_data'), 403);
        $today = app(ShopClock::class)->today();
        $from = CarbonImmutable::parse((string) ($state['from'] ?? $today));
        $to = CarbonImmutable::parse((string) ($state['to'] ?? $today));
        $properties = ['dataset' => $dataset, 'format' => $format, 'from' => $from->toDateString(), 'to' => $to->toDateString()];

        if ($from->diffInDays($to) > config()->integer('exports.queue_after_days')) {
            app(AuditLogger::class)->record('export', 'accounting_export_requested', 'Accounting export requested (queued)', $properties, null, $actor);
            GenerateAccountingExport::dispatch($actor->id, $dataset, $from->toDateString(), $to->toDateString(), $format);
            Notification::make()->title(__('admin_export.queued'))->success()->send();

            return null;
        }

        app(AuditLogger::class)->record('export', 'accounting_export', 'Accounting export downloaded', $properties, null, $actor);

        return response()->streamDownload(static function () use ($dataset, $format, $from, $to, $actor): void {
            app(AccountingExportData::class)->writeTo('php://output', $format, $dataset, $from, $to, $actor->can('view_personal_data'));
        }, AccountingExportData::fileName($dataset, $from->toDateString(), $to->toDateString(), $format), ['Content-Type' => AccountingExportData::contentType($format)]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [Action::make('download')->label(__('accounting_export.download'))->action(fn (): ?StreamedResponse => $this->export())];
    }
}
