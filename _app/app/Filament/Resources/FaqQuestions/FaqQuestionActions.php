<?php

declare(strict_types=1);

namespace App\Filament\Resources\FaqQuestions;

use App\Enums\FaqQuestionStatus;
use App\Models\FaqQuestion;
use App\Models\User;
use App\Services\Faq\FaqQuestionService;
use App\Services\Faq\FaqTargets;
use App\Services\Localization\LanguageLabel;
use App\Services\Seo\SeoMetadataStore;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * The three steps a moderator takes on a question sent from the FAQ search (docs/06-panels/blueprints/admin-faq-questions.md):
 * answer it by e-mail, copy it into a page's FAQ list, or set it aside. The same actions stand in the table and on the view page;
 * each checks the `update` permission again inside.
 */
final class FaqQuestionActions
{
    public static function answer(): Action
    {
        return Action::make('answer')->label(__('faq_questions.actions.answer'))->color('success')->icon('heroicon-o-envelope')
            ->visible(static fn (FaqQuestion $record): bool => self::may($record) && $record->status !== FaqQuestionStatus::Rejected)
            ->fillForm(static fn (FaqQuestion $record): array => ['answer' => $record->answer])
            ->schema([
                TextEntry::make('asked')->label(__('faq_questions.columns.question'))->state(static fn (FaqQuestion $record): string => $record->question),
                Textarea::make('answer')->label(__('faq_questions.columns.answer'))->required()->rows(6)->maxLength(SeoMetadataStore::MAX_ANSWER_LENGTH)
                    ->helperText(static fn (FaqQuestion $record): string => __('faq_questions.actions.answer_hint').' '.__('content_language.answer_in', ['language' => LanguageLabel::of($record->locale, app()->getLocale())])),
            ])
            ->action(static function (FaqQuestion $record, array $data): void {
                app(FaqQuestionService::class)->answer($record, (string) $data['answer'], self::actor($record));
                Notification::make()->title(__('faq_questions.actions.answered'))->success()->send();
            });
    }

    public static function addToFaq(): Action
    {
        return Action::make('addToFaq')->label(__('faq_questions.actions.add'))->color('gray')->icon('heroicon-o-queue-list')
            ->visible(static fn (FaqQuestion $record): bool => self::may($record) && $record->answer !== null)
            ->modalDescription(__('faq_questions.actions.target_hint'))
            ->fillForm(static fn (FaqQuestion $record): array => ['faq_question' => $record->question, 'faq_answer' => $record->answer])
            ->schema([
                Select::make('target')->label(__('faq_questions.actions.target'))->required()->searchable()
                    ->options(static fn (FaqQuestion $record): array => app(FaqTargets::class)->options($record->locale)),
                TextInput::make('faq_question')->label(__('faq_questions.actions.faq_question'))->required()->maxLength(SeoMetadataStore::MAX_QUESTION_LENGTH),
                Textarea::make('faq_answer')->label(__('faq_questions.actions.faq_answer'))->required()->rows(6)->maxLength(SeoMetadataStore::MAX_ANSWER_LENGTH),
            ])
            ->action(static function (FaqQuestion $record, array $data): void {
                $target = app(FaqTargets::class)->resolve((string) $data['target']);
                abort_if($target === null, 422);
                app(FaqQuestionService::class)->addToFaq($record, $target, (string) $data['faq_question'], (string) $data['faq_answer'], self::actor($record));
                Notification::make()->title(__('faq_questions.actions.added'))->success()->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')->label(__('faq_questions.actions.reject'))->color('danger')->icon('heroicon-o-archive-box')
            ->visible(static fn (FaqQuestion $record): bool => self::may($record) && $record->status === FaqQuestionStatus::Pending)
            ->requiresConfirmation()
            ->action(static function (FaqQuestion $record): void {
                app(FaqQuestionService::class)->reject($record, self::actor($record));
                Notification::make()->title(__('faq_questions.actions.rejected'))->success()->send();
            });
    }

    private static function may(FaqQuestion $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('update', $record);
    }

    private static function actor(FaqQuestion $record): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can('update', $record), 403);

        return $user;
    }
}
