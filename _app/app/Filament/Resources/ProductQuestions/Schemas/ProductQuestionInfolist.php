<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductQuestions\Schemas;

use App\Filament\Schemas\FormLayout;
use App\Models\ProductQuestion;
use App\Services\Localization\LanguageLabel;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * The whole question and answer for the moderator. The asker's e-mail needs `view_personal_data`, like in the list.
 */
final class ProductQuestionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.details'), [
                TextEntry::make('product_label')->label(__('admin.orders.product')),
                TextEntry::make('asker_display_name')->label(__('admin.reviews.author')),
                TextEntry::make('asker_email')->label(__('admin.customers.email'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->placeholder('—'),
                TextEntry::make('locale')->label(__('content_language.language'))->badge()->formatStateUsing(static fn (string $state): string => LanguageLabel::of($state, app()->getLocale())),
                TextEntry::make('status')->label(__('admin_common.status'))->badge(),
                TextEntry::make('created_at')->label(__('admin.stock.when'))->dateTime(),
            ]),
            FormLayout::card(__('form_layout.cards.texts'), [
                TextEntry::make('question')->label(__('admin.questions.question'))->columnSpanFull()->columnSpanFull(),
                TextEntry::make('answer')->label(__('admin.questions.answer'))->placeholder('—')->columnSpanFull()->columnSpanFull(),
                TextEntry::make('reject_reason')->label(__('admin_moderation.reject_reason'))->visible(static fn (ProductQuestion $record): bool => filled($record->getAttribute('reject_reason')))
                    ->formatStateUsing(static fn (string $state): string => (string) __('admin.reviews.reasons.'.$state)),
            ]),
        ]);
    }
}
