<?php

declare(strict_types=1);

namespace App\Filament\Resources\FaqQuestions;

use App\Enums\FaqQuestionStatus;
use App\Filament\Resources\FaqQuestions\Pages\ListFaqQuestions;
use App\Filament\Resources\FaqQuestions\Pages\ViewFaqQuestion;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\QueueBadge;
use App\Models\FaqQuestion;
use App\Services\Localization\LanguageLabel;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Questions visitors sent from the FAQ search (docs/06-panels/blueprints/admin-faq-questions.md, spec 097): read, answer by
 * e-mail, copy into a page's FAQ list or set aside. The asker's e-mail needs `view_personal_data`.
 */
final class FaqQuestionResource extends Resource
{
    #[\Override]
    protected static ?string $model = FaqQuestion::class;

    #[\Override]
    protected static ?string $slug = 'faq-question';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('question')->label(__('faq_questions.columns.question'))->limit(120)->wrap()->searchable(),
                TextColumn::make('asker_name')->label(__('faq_questions.columns.asker'))->searchable(),
                TextColumn::make('asker_email')->label(__('faq_questions.columns.email'))->placeholder('—')->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('locale')->label(__('faq_questions.columns.locale'))->badge()->formatStateUsing(static fn (string $state): string => LanguageLabel::of($state, app()->getLocale())),
                TextColumn::make('asked_on')->label(__('faq_questions.columns.asked_on'))->placeholder('—')->toggleable(),
                TextColumn::make('status')->label(__('faq_questions.columns.status'))->badge(),
                TextColumn::make('listed_on')->label(__('faq_questions.columns.listed_on'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label(__('faq_questions.columns.created'))->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('faq_questions.columns.status'))->options(EnumOptions::for(FaqQuestionStatus::class)),
                SelectFilter::make('locale')->label(__('faq_questions.columns.locale'))
                    ->options(static fn (): array => app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => LanguageLabel::of((string) $locale->code, app()->getLocale())])->all()),
            ])
            ->recordActions([ViewAction::make(), FaqQuestionActions::answer(), FaqQuestionActions::addToFaq(), FaqQuestionActions::reject()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('faq_questions.model'))->columns(2)->columnSpanFull()->schema([
                TextEntry::make('question')->label(__('faq_questions.columns.question'))->columnSpanFull(),
                TextEntry::make('asker_name')->label(__('faq_questions.columns.asker')),
                TextEntry::make('asker_email')->label(__('faq_questions.columns.email'))->placeholder('—')->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextEntry::make('locale')->label(__('faq_questions.columns.locale'))->formatStateUsing(static fn (string $state): string => LanguageLabel::of($state, app()->getLocale())),
                TextEntry::make('asked_on')->label(__('faq_questions.columns.asked_on'))->placeholder('—')
                    ->url(static fn (FaqQuestion $record): ?string => $record->asked_on === null ? null : rtrim(config()->string('app.url'), '/').$record->asked_on, shouldOpenInNewTab: true),
                TextEntry::make('status')->label(__('faq_questions.columns.status'))->badge(),
                TextEntry::make('created_at')->label(__('faq_questions.columns.created'))->dateTime(),
                TextEntry::make('answer')->label(__('faq_questions.columns.answer'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('answered_at')->label(__('faq_questions.columns.answered_at'))->dateTime()->placeholder('—'),
                TextEntry::make('listed_on')->label(__('faq_questions.columns.listed_on'))->placeholder('—'),
            ]),
        ]);
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(FaqQuestion::query()->where('status', FaqQuestionStatus::Pending->value));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqQuestions::route('/'),
            'view' => ViewFaqQuestion::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('faq_questions.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('faq_questions.title');
    }
}
