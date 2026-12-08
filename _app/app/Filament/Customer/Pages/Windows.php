<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Filament\Customer\Concerns\ConfiguresListTable;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Services\Customers\CustomerWindows;
use App\Services\Routing\StorePages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * The member's windows at /pencerelerim/ (K-10, docs/06-panels/blueprints/customer-windows.md): sizes ordered before, each
 * opening its product at that size, and a way to the favourites of the shop.
 */
final class Windows extends Page implements HasTable
{
    use ConfiguresListTable;
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Shopping;

    #[\Override]
    protected static ?int $navigationSort = 50;

    public static function getNavigationLabel(): string
    {
        return __('customer.windows.title');
    }

    public function getTitle(): string
    {
        return __('customer.windows.title');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('favorites')->label(__('customer.windows.favorites'))->icon(Heroicon::OutlinedHeart)->color('gray')
                ->url(app(StorePages::class)->url('favorites')),
        ];
    }

    /**
     * @return list<array{id: string, room: string, product: string, size: string, url: string|null}>
     */
    public function rows(): array
    {
        return app(CustomerWindows::class)->of((int) Auth::id(), app()->getLocale());
    }

    public function table(Table $table): Table
    {
        return $this->withEmptyState(
            $table
                ->records(fn (): array => collect($this->rows())->keyBy('id')->all())
                ->paginated(false)
                ->columns([
                    TextColumn::make('room')->label(__('customer.windows.room'))->placeholder('—'),
                    TextColumn::make('product')->label(__('customer.windows.product')),
                    TextColumn::make('size')->label(__('customer.windows.size')),
                ])
                ->recordActions([
                    Action::make('order')->label(__('customer.windows.again'))->icon(Heroicon::OutlinedArrowPath)
                        ->url(static fn (array $record): ?string => $record['url'] ?? null)
                        ->visible(static fn (array $record): bool => ($record['url'] ?? null) !== null),
                ]),
            __('customer.windows.empty'),
            url('/'),
            __('customer.empty_actions.start_shopping'),
        );
    }

    protected static function addressKey(): string
    {
        return 'windows';
    }
}
