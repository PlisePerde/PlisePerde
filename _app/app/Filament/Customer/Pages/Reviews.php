<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Enums\OrderStatus;
use App\Exceptions\Reviews\ReviewException;
use App\Filament\Customer\Concerns\ConfiguresListTable;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Filament\Customer\Support\WriteReviewAction;
use App\Filament\Customer\Widgets\MyQuestionsWidget;
use App\Filament\Customer\Widgets\PendingReviewsWidget;
use App\Models\Order;
use App\Models\User;
use App\Services\Reviews\StoreReviewService;
use App\Services\Services\FittedOrder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use UnitEnum;

/**
 * The member's reviews at /degerlendirmeler/ (YRM-04): write one for a delivered line of an own order, see the
 * status of the earlier ones. Nothing is public before a moderator approves it (YRM-15).
 */
final class Reviews extends Page implements HasTable
{
    use ConfiguresListTable;
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Support;

    #[\Override]
    protected static ?int $navigationSort = 30;

    public static function getNavigationLabel(): string
    {
        return __('customer.reviews.title');
    }

    public function getTitle(): string
    {
        return __('customer.reviews.title');
    }

    /**
     * @return list<array{id: string, product: string, rating: int, status: string, reply: string|null}>
     */
    public function rows(): array
    {
        return array_values(DB::table('reviews as r')->join('order_items as i', 'i.id', '=', 'r.order_item_id')->join('orders as o', 'o.id', '=', 'r.order_id')->where('o.user_id', Auth::id())->orderByDesc('r.id')->limit(100)
            ->get(['r.id', 'i.product_title_snapshot', 'r.rating', 'r.status', 'r.admin_reply'])
            ->map(static fn (object $row): array => ['id' => (string) $row->id, 'product' => (string) $row->product_title_snapshot, 'rating' => (int) $row->rating, 'status' => (string) __('customer.reviews.statuses.'.$row->status), 'reply' => is_string($row->admin_reply) ? $row->admin_reply : null])
            ->all());
    }

    /**
     * The member's own store reviews with the same status words, listed after the product reviews (blueprint admin-store-review).
     *
     * @return list<array{id: string, product: string, rating: int, status: string, reply: string|null}>
     */
    public function storeRows(): array
    {
        return array_values(DB::table('store_reviews as s')->join('orders as o', 'o.id', '=', 's.order_id')->where('o.user_id', Auth::id())->orderByDesc('s.id')->limit(100)
            ->get(['s.id', 'o.order_number', 's.rating', 's.status'])
            ->map(static fn (object $row): array => ['id' => 'store-'.$row->id, 'product' => (string) __('store_review_list.title', ['order' => (string) $row->order_number]), 'rating' => (int) $row->rating, 'status' => (string) __('customer.reviews.statuses.'.$row->status), 'reply' => null])
            ->all());
    }

    /**
     * The tables keep the rows they read before a review was sent; they are read again so the new review shows at once.
     */
    #[On(WriteReviewAction::CHANGED_EVENT)]
    public function refreshReviews(): void
    {
        $this->flushCachedTableRecords();
    }

    public function table(Table $table): Table
    {
        return $this->withEmptyState(
            $table
                ->records(fn (): array => collect([...$this->rows(), ...$this->storeRows()])->keyBy('id')->all())
                ->paginated(false)
                ->columns([
                    TextColumn::make('product')->label(__('customer.reviews.line'))->weight(FontWeight::SemiBold)
                        ->description(static fn (array $record): ?string => $record['reply']),
                    TextColumn::make('rating')->label(__('customer.reviews.rating'))
                        ->formatStateUsing(static fn (int $state): string => str_repeat('★', $state)),
                    TextColumn::make('status')->label(__('customer.orders.status'))->badge(),
                ]),
            __('customer.reviews.empty'),
            Orders::getUrl(),
            __('customer.empty_actions.my_orders'),
        )->emptyStateDescription(static fn (): ?string => WriteReviewAction::lineOptions() === [] ? (string) __('storefront_states.no_reviewable') : null);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->storeReviewAction(),
            WriteReviewAction::make()->visible(static fn (): bool => WriteReviewAction::lineOptions() !== []),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return WriteReviewAction::lineOptions() === [] ? [] : [PendingReviewsWidget::class];
    }

    protected function getFooterWidgets(): array
    {
        return [MyQuestionsWidget::class];
    }

    private function storeReviewAction(): Action
    {
        return Action::make('writeStoreReview')
            ->label(__('customer.reviews.write_store'))
            ->color('gray')
            ->schema([
                Select::make('order_id')->label(__('customer.returns.order'))->required()->live()->options(static fn (): array => Order::query()->where('user_id', Auth::id())->whereIn('status', OrderStatus::receivedValues())->whereNotExists(static function ($query): void {
                    $query->select(DB::raw(1))->from('store_reviews')->whereColumn('store_reviews.order_id', 'orders.id');
                })->orderByDesc('id')->pluck('order_number', 'id')->all()),
                Select::make('rating')->label(__('customer.reviews.rating'))->required()->options(WriteReviewAction::stars()),
                Select::make('delivery')->label(__('customer.reviews.delivery'))->options(WriteReviewAction::stars()),
                Select::make('communication')->label(__('customer.reviews.communication'))->options(WriteReviewAction::stars()),
                // Installation is rated only for an order the shop's team fitted (YRM-30).
                Select::make('installation')->label(__('customer.reviews.installation'))->options(WriteReviewAction::stars())
                    ->visible(static fn (Get $get): bool => (int) $get('order_id') > 0 && app(FittedOrder::class)->is((int) $get('order_id'))),
                Textarea::make('body')->label(__('customer.reviews.body'))->maxLength(config()->integer('reviews.store_review_body_max_chars')),
                Toggle::make('anonymous')->label(__('customer.reviews.anonymous')),
            ])
            ->action(function (array $data, Action $action): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);
                $order = Order::query()->where('id', (int) $data['order_id'])->where('user_id', $actor->id)->firstOrFail();
                $part = static fn (string $key): ?int => isset($data[$key]) && $data[$key] !== '' ? (int) $data[$key] : null;

                try {
                    app(StoreReviewService::class)->submit($order, (int) $data['rating'], ['delivery' => $part('delivery'), 'communication' => $part('communication'), 'installation' => $part('installation')], isset($data['body']) ? (string) $data['body'] : null, (bool) ($data['anonymous'] ?? false), $actor->id, app()->getLocale());
                } catch (ReviewException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();
                    $action->halt();

                    return;
                }

                $this->flushCachedTableRecords();
                $this->dispatch(WriteReviewAction::CHANGED_EVENT);
                Notification::make()->title(__('customer.reviews.created'))->success()->send();
            });
    }

    protected static function addressKey(): string
    {
        return 'reviews';
    }
}
