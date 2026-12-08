<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductQuestions;

use App\Enums\ProductQuestionStatus;
use App\Exceptions\Questions\QuestionException;
use App\Filament\Resources\ProductQuestions\Pages\ListProductQuestions;
use App\Filament\Resources\ProductQuestions\Schemas\ProductQuestionInfolist;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\ModerationFields;
use App\Filament\Support\ModerationQueueTabs;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\QueueBulkAction;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\User;
use App\Rules\MasksOnly;
use App\Services\Localization\LanguageLabel;
use App\Services\Localization\Locales;
use App\Services\Questions\ProductQuestionService;
use App\Services\Reviews\PublicTextRedaction;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Product questions for moderators (docs/06-panels/blueprints/admin-product-question.md): answer-and-publish or reject.
 * The asker's e-mail needs `view_personal_data`; every action needs `moderate_reviews` and `update`, checked again inside.
 */
final class ProductQuestionResource extends Resource
{
    #[\Override]
    protected static ?string $model = ProductQuestion::class;

    #[\Override]
    protected static ?string $slug = 'product-question';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_label')->label(__('admin.orders.product'))->url(static fn (ProductQuestion $record): ?string => self::productUrl($record))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'product_id', 'product_translations', 'name', $search, 'product_id')),
                TextColumn::make('question')->label(__('admin.questions.question'))->limit(120)->wrap()->searchable(),
                TextColumn::make('locale')->label(__('content_language.language'))->badge()->formatStateUsing(static fn (string $state): string => LanguageLabel::of($state, app()->getLocale())),
                TextColumn::make('asker_display_name')->label(__('admin.reviews.author'))->searchable(),
                TextColumn::make('asker_email')->label(__('admin.customers.email'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->placeholder('—'),
                TextColumn::make('status')->label(__('admin_common.status'))->badge(),
                TextColumn::make('waiting')->label(__('order_ops.moderation.waiting'))->placeholder('—')->since()
                    ->state(static fn (ProductQuestion $record): mixed => $record->status === ProductQuestionStatus::Pending ? $record->getAttribute('created_at') : null)
                    ->color(static fn (ProductQuestion $record): ?string => $record->status === ProductQuestionStatus::Pending && $record->getAttribute('created_at') !== null && now()->subHours(config()->integer('panel_limits.questions.answer_target_hours'))->greaterThan($record->getAttribute('created_at')) ? 'danger' : null),
                TextColumn::make('created_at')->label(__('admin.stock.when'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->select('product_questions.*')->addSelect([
                'product_label' => RowLookup::translated('product_translations', 'name', 'product_id', 'product_questions', 'product_id', app(Locales::class)->default()->code),
            ]))
            ->defaultSort(static fn (Builder $query, ListProductQuestions $livewire): Builder => ModerationQueueTabs::order($query, $livewire->activeTab))
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(ProductQuestionStatus::class)),
                SelectFilter::make('locale')->label(__('content_language.language'))
                    ->options(static fn (): array => app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => LanguageLabel::of((string) $locale->code, app()->getLocale())])->all()),
            ])
            ->toolbarActions([BulkActionGroup::make([self::rejectSelected()])])
            ->recordActions([
                ViewAction::make(),
                Action::make('answer')->label(__('admin.questions.actions.answer'))->color('success')
                    ->visible(static fn (ProductQuestion $record): bool => self::may($record) && $record->status !== ProductQuestionStatus::Rejected)
                    ->modalDescription(__('queue_hints.answer_publishes'))
                    ->schema([
                        TextEntry::make('asked_product')->label(__('admin.orders.product'))->state(static fn (ProductQuestion $record): string => (string) $record->getAttribute('product_label')),
                        TextEntry::make('asked_question')->label(__('admin.questions.question'))->state(static fn (ProductQuestion $record): string => $record->question),
                        Textarea::make('answer')->label(__('admin.questions.answer'))->required()->maxLength(4000)->default(static fn (ProductQuestion $record): ?string => $record->answer)
                        // The page and the e-mail show the answer in the question's own language.
                            ->helperText(static fn (ProductQuestion $record): string => (string) __('content_language.answer_in', ['language' => LanguageLabel::of((string) $record->getAttribute('locale'), app()->getLocale())])),
                    ])
                    ->action(static function (ProductQuestion $record, array $data): void {
                        $actor = self::actor($record);
                        self::run(static fn () => app(ProductQuestionService::class)->answer($record->public_id, (string) $data['answer'], $actor->id));
                    }),
                Action::make('reject')->label(__('admin.questions.actions.reject'))->color('danger')
                    ->visible(static fn (ProductQuestion $record): bool => self::may($record) && $record->status !== ProductQuestionStatus::Rejected)
                    ->schema([ModerationFields::rejectReason()])
                    ->action(static function (ProductQuestion $record, array $data): void {
                        $actor = self::actor($record);
                        self::run(static fn () => app(ProductQuestionService::class)->reject($record->public_id, $actor->id, (string) $data['reason']));
                    }),
                Action::make('reopen')->label(__('content_followups.questions.reopen'))->color('gray')
                    ->visible(static fn (ProductQuestion $record): bool => self::may($record) && $record->status === ProductQuestionStatus::Rejected)
                    ->modalDescription(__('content_followups.questions.reopen_help'))
                    ->schema([Textarea::make('reason')->label(__('content_followups.questions.reopen_reason'))->required()->maxLength(500)])
                    ->action(static function (ProductQuestion $record, array $data): void {
                        $actor = self::actor($record);
                        self::run(static fn () => app(ProductQuestionService::class)->reopen($record->public_id, (string) $data['reason'], $actor->id));
                    }),
                Action::make('redact')->label(__('admin_moderation.redact'))->color('gray')
                    ->visible(static fn (ProductQuestion $record): bool => self::may($record))
                    ->modalDescription(__('admin_moderation.redact_hint'))
                    ->fillForm(static fn (ProductQuestion $record): array => ['question' => $record->question, 'answer' => $record->answer])
                    ->schema([
                        Textarea::make('question')->label(__('admin_moderation.question'))->required()->maxLength(5000)->rule(static fn (ProductQuestion $record): MasksOnly => new MasksOnly($record->question)),
                        Textarea::make('answer')->label(__('admin_moderation.answer'))->maxLength(4000),
                    ])
                    ->action(static function (ProductQuestion $record, array $data): void {
                        $actor = self::actor($record);
                        self::run(static fn () => app(PublicTextRedaction::class)->question($record->public_id, (string) $data['question'], $data['answer'] ?? null, $actor->id));
                    }),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProductQuestionInfolist::configure($schema);
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(ProductQuestion::query()->where('status', ProductQuestionStatus::Pending->value));
    }

    private static function productUrl(ProductQuestion $record): ?string
    {
        $product = Product::query()->find($record->getAttribute('product_id'));

        return $product instanceof Product && ProductResource::canEdit($product) ? ProductResource::getUrl('edit', ['record' => $product]) : null;
    }

    public static function getPages(): array
    {
        return ['index' => ListProductQuestions::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.product_question');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.questions.title');
    }

    private static function rejectSelected(): BulkAction
    {
        return QueueBulkAction::make(
            'rejectSelected',
            static fn (Model $record): bool => $record instanceof ProductQuestion && self::may($record) && $record->status === ProductQuestionStatus::Pending,
            static function (Model $record, array $data): void {
                assert($record instanceof ProductQuestion);
                app(ProductQuestionService::class)->reject($record->public_id, self::actor($record)->id, (string) $data['reason']);
            },
            static fn (): bool => (bool) Auth::user()?->can('moderate_reviews'),
            QuestionException::class,
        )->label(__('admin_queue_tables.reject_selected'))->color('danger')->schema([ModerationFields::rejectReason()]);
    }

    private static function may(ProductQuestion $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('moderate_reviews') && $user->can('update', $record);
    }

    private static function actor(ProductQuestion $record): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can('moderate_reviews') && $user->can('update', $record), 403);

        return $user;
    }

    /**
     * @param  callable(): mixed  $step
     */
    private static function run(callable $step): void
    {
        try {
            $step();
        } catch (QuestionException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('admin.questions.updated'))->success()->send();
    }
}
