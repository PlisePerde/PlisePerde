<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Schemas;

use App\Filament\Resources\Invoices\InvoiceLinks;
use App\Models\Invoice;
use App\Services\Invoicing\InvoicePanelLink;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * One legal document on its own page: what it is, what it amounts to and what the integrator said about it
 * (docs/06-panels/blueprints/admin-invoice.md §3). Read only; the same actions as in the list sit in the header.
 */
final class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $money = static fn (Invoice $record, int $minor): string => app(MoneyFormatter::class)->formatMinor($minor, $record->currency_code, app()->getLocale());

        return $schema->columns(1)->components([
            Section::make(__('model_labels.invoice'))->columns(3)->schema([
                TextEntry::make('document_number')->label(__('admin.invoices.number'))->placeholder('—')->copyable(),
                TextEntry::make('order')->label(__('admin.orders.number'))->state(static fn (Invoice $record): string => (string) DB::table('orders')->where('id', $record->order_id)->value('order_number'))
                    ->url(static fn (Invoice $record): ?string => InvoiceLinks::order($record->order_id)),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.invoices.statuses.'.$state)),
                TextEntry::make('kind')->label(__('admin.invoices.kind'))->formatStateUsing(static fn (string $state): string => (string) __('admin.invoices.kinds.'.$state)),
                TextEntry::make('document_type')->label(__('admin.invoices.type'))->formatStateUsing(static fn (string $state): string => (string) __('admin.invoices.types.'.$state)),
                IconEntry::make('pdf')->label(__('e_invoice.invoice.pdf'))->boolean()->state(static fn (Invoice $record): bool => $record->pdf_path !== null),
                TextEntry::make('total_minor')->label(__('admin.orders.total'))->state(static fn (Invoice $record): string => $money($record, $record->total_minor))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextEntry::make('tax_minor')->label(__('admin.invoices.tax'))->state(static fn (Invoice $record): string => $money($record, $record->tax_minor))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextEntry::make('issued_at')->label(__('admin.invoices.issued'))->dateTime()->placeholder('—'),
                TextEntry::make('provider')->label(__('admin_queue_tables.provider')),
                TextEntry::make('provider_document_id')->label(__('admin.invoices.provider_document'))->placeholder('—'),
                TextEntry::make('provider_panel')->hiddenLabel()->state(static fn (): string => (string) __('e_invoice.invoice.open_panel'))
                    ->url(static fn (Invoice $record): ?string => app(InvoicePanelLink::class)->for($record), shouldOpenInNewTab: true)->visible(static fn (Invoice $record): bool => app(InvoicePanelLink::class)->for($record) !== null),
                TextEntry::make('emailed_at')->label(__('admin.invoices.emailed'))->dateTime()->placeholder('—'),
                TextEntry::make('provider_state')->label(__('admin.invoices.provider_state'))->placeholder('—')
                    ->helperText(static fn (Invoice $record): ?string => $record->provider_state_checked_at === null ? null : app(ShopClock::class)->panelDateTime($record->provider_state_checked_at)),
                TextEntry::make('cancelled_at')->label(__('admin.invoices.cancelled_at'))->date()->visible(static fn (Invoice $record): bool => $record->cancelled_at !== null)
                    ->helperText(static fn (Invoice $record): ?string => $record->cancellation_reason),
                TextEntry::make('last_error')->label(__('admin.invoices.error'))->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(__('order_ops.invoice.linked'))->visible(static fn (Invoice $record): bool => InvoiceLinks::related($record) !== [])->schema([
                RepeatableEntry::make('linked')->hiddenLabel()->contained(false)->state(static fn (Invoice $record): array => InvoiceLinks::related($record))->schema([
                    TextEntry::make('label')->hiddenLabel()->url(static fn (TextEntry $component): ?string => data_get($component->getContainer()->getConstantState(), 'url')),
                ]),
            ]),
        ]);
    }
}
