<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Filament\Customer\Concerns\ConfiguresListTable;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Models\Product;
use App\Models\User;
use App\Services\Automations\BackInStockService;
use App\Services\Routing\SlugRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * The member's stock notifications at /stok-bildirimleri/ (OTM-25): only the signed-in user's own open subscriptions, with cancel.
 */
final class StockAlerts extends Page implements HasTable
{
    use ConfiguresListTable;
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Support;

    #[\Override]
    protected static ?int $navigationSort = 40;

    public static function getNavigationLabel(): string
    {
        return __('customer.stock_alerts.title');
    }

    public function getTitle(): string
    {
        return __('customer.stock_alerts.title');
    }

    /**
     * @return list<array{id: string, product: string, status: string}>
     */
    public function rows(): array
    {
        $rows = [];

        foreach (DB::table('back_in_stock_subscriptions')->where('user_id', Auth::id())->whereIn('status', ['pending_confirmation', 'active'])->orderByDesc('id')->limit(100)->get() as $row) {
            $product = Product::query()->find((int) $row->product_id);
            $title = $product instanceof Product ? ($product->translated('name', app()->getLocale()) ?? app(SlugRegistry::class)->slugOf($product, app()->getLocale()) ?? '') : '';
            $rows[] = ['id' => (string) $row->public_id, 'product' => (string) $title, 'status' => __('customer.stock_alerts.statuses.'.$row->status)];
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
                    TextColumn::make('product')->label(__('customer_extra.stock_alerts.product')),
                    TextColumn::make('status')->label(__('customer.orders.status'))->badge(),
                ])
                ->recordActions([
                    Action::make('cancel')->label(__('customer.stock_alerts.cancel'))->icon(Heroicon::OutlinedXMark)->color('danger')
                        ->requiresConfirmation()->modalHeading(__('customer.stock_alerts.confirm'))
                        ->action(fn (array $record) => $this->cancel((string) $record['id'])),
                ]),
            __('customer.stock_alerts.empty'),
            url('/'),
            __('customer.empty_actions.start_shopping'),
        );
    }

    public function cancel(string $publicId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        if (app(BackInStockService::class)->cancelOwn($publicId, $user->id)) {
            Notification::make()->title(__('customer.stock_alerts.cancelled'))->success()->send();
        }
    }

    protected static function addressKey(): string
    {
        return 'stock_alerts';
    }
}
