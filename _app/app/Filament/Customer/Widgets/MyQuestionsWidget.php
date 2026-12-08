<?php

declare(strict_types=1);

namespace App\Filament\Customer\Widgets;

use App\Services\Reviews\CustomerReviewData;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

/**
 * The member's own product questions with their state and, once published, the shop's answer (T-4.3.05).
 */
final class MyQuestionsWidget extends TableWidget
{
    #[\Override]
    protected static bool $isLazy = false;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[\Override]
    public function table(Table $table): Table
    {
        return $table
            ->heading(__('customer_reviews.questions'))
            ->records(static fn (): array => app(CustomerReviewData::class)->questions((int) Auth::id(), app()->getLocale()))
            ->paginated(false)
            ->emptyStateHeading(__('customer_reviews.no_questions'))
            ->emptyStateDescription(null)
            ->columns([
                TextColumn::make('product')->label(__('customer.reviews.line'))->weight(FontWeight::SemiBold),
                TextColumn::make('question')->label(__('customer_reviews.question'))->wrap()
                    ->description(static fn (array $record): ?string => $record['answer']),
                TextColumn::make('status')->label(__('customer.orders.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('customer_reviews.statuses.'.$state)),
                TextColumn::make('date')->label(__('customer_reviews.date')),
            ]);
    }
}
