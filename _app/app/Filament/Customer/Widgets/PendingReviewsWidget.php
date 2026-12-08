<?php

declare(strict_types=1);

namespace App\Filament\Customer\Widgets;

use App\Filament\Customer\Support\WriteReviewAction;
use App\Services\Reviews\CustomerReviewData;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

/**
 * The member's delivered lines still waiting for a review, each with "write a review" ready for that line.
 *
 * Access only needs a signed-in member: the page leaves the widget out when nothing is waiting. Tying access to "something
 * is waiting" made the widget's own refresh after the last review answer 403, which stopped the page from refreshing too.
 */
final class PendingReviewsWidget extends TableWidget
{
    #[\Override]
    protected static bool $isLazy = false;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[\Override]
    public static function canView(): bool
    {
        return Auth::check();
    }

    #[On(WriteReviewAction::CHANGED_EVENT)]
    public function refreshPendingLines(): void
    {
        $this->flushCachedTableRecords();
    }

    #[\Override]
    public function table(Table $table): Table
    {
        return $table
            ->heading(__('customer_reviews.pending'))
            ->records(static fn (): array => app(CustomerReviewData::class)->pendingLines((int) Auth::id()))
            ->paginated(false)
            ->columns([
                TextColumn::make('product')->label(__('customer.reviews.line'))->weight(FontWeight::SemiBold),
                TextColumn::make('order_number')->label(__('customer_reviews.order_number')),
            ])
            ->recordActions([
                WriteReviewAction::make('writeLineReview')->fillForm(static fn (array $record): array => ['order_item_id' => (int) $record['id']]),
            ]);
    }
}
