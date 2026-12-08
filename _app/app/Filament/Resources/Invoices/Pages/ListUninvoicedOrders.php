<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\UninvoicedSummary;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Invoicing\UninvoicedOrders;
use App\Services\Localization\MoneyFormatter;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Orders without an invoice" (TCB-19; docs/06-panels/blueprints/admin-invoice.md section 5.1). Read only.
 */
final class ListUninvoicedOrders extends Page implements HasTable
{
    use InteractsWithTable;

    #[\Override]
    protected static string $resource = InvoiceResource::class;

    public function mount(): void
    {
        abort_unless(InvoiceResource::canViewAny(), 403);
    }

    public function getTitle(): string
    {
        return __('admin_uninvoiced.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([UninvoicedSummary::section(), EmbeddedTable::make()]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [UninvoicedSummary::export()];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(app(UninvoicedOrders::class)->oldestDeliveryFirst())
            ->columns([
                TextColumn::make('order_number')->label(__('admin.orders.number'))->searchable(),
                TextColumn::make('placed_at')->label(__('admin_uninvoiced.placed_at'))->dateTime()->sortable(),
                TextColumn::make('delivered_at')->label(__('admin_uninvoiced.delivered_at'))->dateTime()->placeholder('—')->sortable(),
                TextColumn::make('due')->label(__('admin_uninvoiced.due'))->badge()->placeholder(__('admin_uninvoiced.not_delivered'))
                    ->state(static fn (Order $record): ?string => self::dueText(self::daysLeft($record)))
                    ->color(static fn (Order $record): string => match (true) {
                        self::daysLeft($record) < 0 => 'danger',
                        self::daysLeft($record) <= 2 => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('total')->label(__('admin.orders.total'))->state(static fn (Order $record): string => app(MoneyFormatter::class)->formatMinor($record->total_minor, $record->currency_code, app()->getLocale())),
                TextColumn::make('reason')->label(__('admin_uninvoiced.reason'))->badge()->state(static fn (Order $record): string => (string) __('admin_uninvoiced.reasons.'.app(UninvoicedOrders::class)->reason($record))),
            ])
            ->filters(UninvoicedSummary::filters())
            ->recordActions([UninvoicedSummary::documentAction()])
            ->recordUrl(static fn (Order $record): ?string => OrderResource::canView($record) ? OrderResource::getUrl('view', ['record' => $record]) : null)
            ->defaultSort(static fn (Builder $query): Builder => $query->orderByRaw('delivered_at is null')->orderBy('delivered_at')->orderBy('placed_at'))
            ->emptyStateHeading(__('admin_uninvoiced.empty'));
    }

    private static function daysLeft(Order $record): ?int
    {
        $deliveredAt = $record->getAttribute('delivered_at');

        return app(UninvoicedOrders::class)->daysLeft(is_string($deliveredAt) ? $deliveredAt : null, app(GeneralSettings::class)->timezone);
    }

    private static function dueText(?int $days): ?string
    {
        if ($days === null) {
            return null;
        }

        return $days < 0 ? (string) __('admin_uninvoiced.overdue', ['days' => -$days]) : (string) __('admin_uninvoiced.days_left', ['days' => $days]);
    }
}
