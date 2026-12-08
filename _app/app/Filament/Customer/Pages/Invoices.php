<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Filament\Customer\Concerns\ConfiguresListTable;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Models\Invoice;
use App\Services\Audit\AuditLogger;
use App\Services\Invoicing\InvoiceFiles;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * The member's legal documents at /faturalar/ (DOK-28): only issued documents of the member's own orders, with the
 * integrator's number and its stored PDF (docs/03-domain/documents.md).
 */
final class Invoices extends Page implements HasTable
{
    use ConfiguresListTable;
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Shopping;

    #[\Override]
    protected static ?int $navigationSort = 30;

    public static function getNavigationLabel(): string
    {
        return __('customer.invoices.title');
    }

    public function getTitle(): string
    {
        return __('customer.invoices.title');
    }

    public function table(Table $table): Table
    {
        $formatter = app(MoneyFormatter::class);
        $currencies = app(BaseCurrency::class);

        return $this->withEmptyState(
            $table
                ->query(static fn (): Builder => Invoice::query()->select('invoices.*')
                    ->addSelect(['order_number' => DB::table('orders')->select('order_number')->whereColumn('orders.id', 'invoices.order_id')])
                    ->where('status', 'issued')
                    ->whereIn('order_id', DB::table('orders')->where('user_id', Auth::id())->select('id'))
                    ->orderByDesc('id'))
                ->columns([
                    TextColumn::make('document_number')->label(__('customer.invoices.number'))->searchable(),
                    TextColumn::make('order_number')->label(__('customer.orders.number')),
                    TextColumn::make('kind')->label(__('customer.invoices.kind'))
                        ->state(static fn (Invoice $record): string => __('customer.invoices.kinds.'.$record->kind).' · '.__('admin.invoices.types.'.$record->document_type)),
                    TextColumn::make('issued_at')->label(__('customer.orders.date'))->sortable()
                        ->state(static fn (Invoice $record): string => $record->issued_at?->setTimezone(app(GeneralSettings::class)->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('LL') ?? ''),
                    TextColumn::make('total_minor')->label(__('customer.orders.total'))
                        ->state(static fn (Invoice $record): string => $formatter->format(Money::ofMinor((int) $record->total_minor, (string) $record->currency_code, $currencies->exponentOf((string) $record->currency_code)), app()->getLocale())),
                ])
                ->recordActions([
                    Action::make('download')->label(__('e_invoice.invoice.download'))->icon(Heroicon::OutlinedArrowDownTray)
                        ->visible(static fn (Invoice $record): bool => $record->pdf_path !== null)
                        ->action(fn (Invoice $record): StreamedResponse => $this->download($record->public_id)),
                ]),
            __('customer.invoices.empty'),
            Orders::getUrl(),
            __('customer.empty_actions.my_orders'),
        );
    }

    /**
     * The stored PDF of one of the member's own issued documents (DOK-32); anything else is not found.
     */
    public function download(string $publicId): StreamedResponse
    {
        $invoice = Invoice::query()->where('public_id', $publicId)->where('status', 'issued')
            ->whereIn('order_id', DB::table('orders')->where('user_id', Auth::id())->select('id'))->first();
        $pdf = $invoice instanceof Invoice ? app(InvoiceFiles::class)->contents($invoice) : null;

        abort_if(! $invoice instanceof Invoice || $pdf === null, 404);
        app(AuditLogger::class)->record('documents', 'downloaded', 'Legal invoice downloaded', ['document' => 'invoice', 'public_id' => $invoice->public_id, 'actor' => 'customer'], $invoice);

        return response()->streamDownload(static function () use ($pdf): void {
            echo $pdf;
        }, __('invoice_mail.file', ['number' => (string) $invoice->document_number]).'.pdf', ['Content-Type' => 'application/pdf']);
    }

    protected static function addressKey(): string
    {
        return 'invoices';
    }
}
