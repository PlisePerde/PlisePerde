<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Schemas;

use App\Filament\Schemas\FormLayout;
use App\Models\Review;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

/**
 * The whole review for the moderator's decision (YRM-17): the untrimmed text, every photo and the public reply.
 * The photos go through the guarded photo route, which shows pending ones to moderators only (YRM-09).
 */
final class ReviewInfolist
{
    /**
     * The rating in words and stars, so it reads without counting symbols.
     */
    public static function stars(int $rating): string
    {
        return $rating.'/5 '.str_repeat('★', $rating);
    }

    public static function configure(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.details'), [
                TextEntry::make('product')->label(__('admin.orders.product'))->state(static fn (Review $record): string => (string) $record->getAttribute('product_title')),
                TextEntry::make('rating')->label(__('admin.reviews.rating'))->formatStateUsing(static fn (int $state): string => self::stars($state)),
                ...ReviewOrderEntries::make(),
                TextEntry::make('author_display_name')->label(__('admin.reviews.author')),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('customer.reviews.statuses.'.$state)),
                TextEntry::make('created_at')->label(__('admin.stock.when'))->dateTime(),
            ]),
            FormLayout::card(__('form_layout.cards.texts'), [
                TextEntry::make('title')->label(__('panel_columns.review_title'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('body')->label(__('admin.reviews.body'))->placeholder('—')->columnSpanFull()->columnSpanFull(),
                ImageEntry::make('photo_files')->label(__('panel_columns.review_photos'))->columnSpanFull()->square()->imageHeight(160)
                    ->getStateUsing(static fn (Review $record): array => ReviewPhotoUrls::of($record))
                    ->url(static fn (?string $state): ?string => $state, shouldOpenInNewTab: true)
                    ->placeholder('—')->columnSpanFull(),
                TextEntry::make('admin_reply')->label(__('admin.reviews.reply'))->placeholder('—')->columnSpanFull()->columnSpanFull(),
                TextEntry::make('reject_reason')->label(__('admin.reviews.reason'))->visible(static fn (Review $record): bool => filled($record->getAttribute('reject_reason')))
                    ->formatStateUsing(static fn (string $state): string => (string) __('admin.reviews.reasons.'.$state)),
                TextEntry::make('hide_reason')->label(__('admin_moderation.hide_reason'))->visible(static fn (Review $record): bool => filled($record->getAttribute('hide_reason')))->columnSpanFull(),
            ]),
        ]);
    }
}
