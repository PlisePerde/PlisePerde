<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreReviews\Schemas;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Schemas\FormLayout;
use App\Models\Order;
use App\Models\StoreReview;
use App\Services\Localization\LanguageLabel;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

/**
 * The whole store review for the moderator's decision (YRM-17): the untrimmed text and the optional sub-ratings.
 */
final class StoreReviewInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $stars = static fn (int|string $state): string => str_repeat('★', (int) $state);

        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.details'), [
                TextEntry::make('order')->label(__('admin.orders.number'))->state(static fn (StoreReview $record): string => (string) $record->getAttribute('order_number'))
                    ->url(static function (StoreReview $record): ?string {
                        $order = Order::query()->find($record->order_id);

                        return $order !== null && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
                    }),
                TextEntry::make('locale')->label(__('content_language.language'))->badge()->placeholder('—')->formatStateUsing(static fn (string $state): string => LanguageLabel::of($state, app()->getLocale())),
                TextEntry::make('author_display_name')->label(__('admin.reviews.author')),
                TextEntry::make('source')->label(__('admin.reviews.source'))->badge()->placeholder('—')->formatStateUsing(static fn (string $state): string => in_array($state, ['google_maps', 'owner'], true) ? (string) __('store.store_reviews.source_'.$state) : $state),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('customer.reviews.statuses.'.$state)),
                TextEntry::make('created_at')->label(__('admin.stock.when'))->dateTime(),
            ]),
            FormLayout::card(__('form_layout.cards.ratings'), [
                TextEntry::make('rating')->label(__('admin.reviews.rating'))->formatStateUsing($stars),
                TextEntry::make('delivery_rating')->label(__('panel_columns.review_delivery_rating'))->formatStateUsing($stars)->placeholder('—'),
                TextEntry::make('communication_rating')->label(__('panel_columns.review_communication_rating'))->formatStateUsing($stars)->placeholder('—'),
                TextEntry::make('installation_rating')->label(__('panel_columns.review_installation_rating'))->formatStateUsing($stars)->placeholder('—'),
            ]),
            FormLayout::card(__('form_layout.cards.texts'), [
                TextEntry::make('body')->label(__('admin.reviews.body'))->placeholder('—')->columnSpanFull()->columnSpanFull(),
                TextEntry::make('admin_reply')->label(__('admin.reviews.reply'))->placeholder('—')->columnSpanFull()->columnSpanFull(),
                TextEntry::make('reject_reason')->label(__('admin_moderation.reject_reason'))->visible(static fn (StoreReview $record): bool => filled($record->reject_reason))
                    ->formatStateUsing(static fn (string $state): string => (string) __('admin.reviews.reasons.'.$state)),
                TextEntry::make('hide_reason')->label(__('admin_moderation.hide_reason'))->visible(static fn (StoreReview $record): bool => filled($record->hide_reason))->columnSpanFull(),
            ]),
        ]);
    }
}
