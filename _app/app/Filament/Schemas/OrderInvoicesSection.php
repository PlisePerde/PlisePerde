<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The legal documents of the order behind a return or service request, each linking to its invoice record; only for members who
 * may see invoices.
 */
final class OrderInvoicesSection
{
    public static function make(): Section
    {
        return Section::make(__('admin.invoices.title'))
            ->visible(static fn (): bool => (bool) Auth::user()?->can('viewAny', Invoice::class))
            ->schema([
                RepeatableEntry::make('invoices')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(50)
                    ->placeholder(__('returns_admin.no_invoices'))
                    ->state(static fn (Model $record): array => Invoice::query()->where('order_id', (int) $record->getAttribute('order_id'))->orderBy('id')->get()
                        ->map(static fn (Invoice $invoice): array => [
                            'number' => $invoice->document_number ?? '—',
                            'kind' => __('customer.invoices.kinds.'.$invoice->kind).' · '.__('admin.invoices.types.'.$invoice->document_type),
                            'status' => (string) __('admin.invoices.statuses.'.$invoice->status),
                            'url' => InvoiceResource::getUrl('view', ['record' => $invoice]),
                        ])->all())
                    ->schema([
                        TextEntry::make('number')->label(__('customer.invoices.number')),
                        TextEntry::make('kind')->label(__('customer.invoices.kind')),
                        TextEntry::make('status')->label(__('admin_common.status')),
                        TextEntry::make('url')->label(__('returns_admin.invoice_record'))->formatStateUsing(static fn (): string => (string) __('returns_admin.open_invoice'))->url(static fn (string $state): string => $state)->color('primary'),
                    ]),
            ]);
    }
}
