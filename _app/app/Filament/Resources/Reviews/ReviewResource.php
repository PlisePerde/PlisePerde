<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews;

use App\Enums\ModerationStatus;
use App\Exceptions\Reviews\ReviewException;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\Schemas\ReviewInfolist;
use App\Filament\Resources\Reviews\Schemas\ReviewPhotoUrls;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\ModerationFields;
use App\Filament\Support\ModerationQueueTabs;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\QueueBulkAction;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\Review;
use App\Models\User;
use App\Rules\MasksOnly;
use App\Services\Localization\LanguageLabel;
use App\Services\Reviews\CustomerPhotos;
use App\Services\Reviews\PublicTextRedaction;
use App\Services\Reviews\ReviewService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Product reviews for moderators (docs/06-panels/blueprints/admin-review.md). The list shows the review text so the
 * decision is about the content, never about the rating (YRM-17). Every action needs `moderate_reviews` and the
 * `update` ability, checked again inside the action.
 */
final class ReviewResource extends Resource
{
    #[\Override]
    protected static ?string $model = Review::class;

    #[\Override]
    protected static ?string $slug = 'review';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product')->label(__('admin.orders.product'))->state(static fn (Review $record): string => (string) $record->getAttribute('product_title'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'order_item_id', 'order_items', 'product_title_snapshot', $search)),
                TextColumn::make('rating')->label(__('admin.reviews.rating'))->formatStateUsing(static fn (int $state): string => ReviewInfolist::stars($state)),
                TextColumn::make('body')->label(__('admin.reviews.body'))->limit(120)->wrap()->placeholder('—')->searchable(),
                ImageColumn::make('photo_files')->label(__('panel_columns.review_photos'))->getStateUsing(static fn (Review $record): array => ReviewPhotoUrls::of($record))->square()->stacked()->limit(3)->limitedRemainingText(),
                TextColumn::make('locale')->label(__('content_language.language'))->badge()->placeholder('—')->formatStateUsing(static fn (string $state): string => LanguageLabel::of($state, app()->getLocale())),
                TextColumn::make('author_display_name')->label(__('admin.reviews.author'))->searchable(),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('customer.reviews.statuses.'.$state)),
                TextColumn::make('created_at')->label(__('admin.stock.when'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'product_title' => RowLookup::value('order_items', 'product_title_snapshot', 'reviews', 'order_item_id'),
                'photo_files' => DB::table('review_photos')->selectRaw('group_concat(file_name)')->whereColumn('review_photos.review_id', 'reviews.id'),
            ]))
            ->defaultSort(static fn (Builder $query, ListReviews $livewire): Builder => ModerationQueueTabs::order($query, $livewire->activeTab))
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(ModerationStatus::class)),
                SelectFilter::make('rating')->label(__('admin.reviews.rating'))->options(static fn (): array => collect(range(1, 5))->mapWithKeys(static fn (int $rating): array => [$rating => ReviewInfolist::stars($rating)])->all()),
            ])
            ->toolbarActions([BulkActionGroup::make([self::approveSelected()])])
            ->recordActions([ViewAction::make(), ...self::actions()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ReviewInfolist::configure($schema);
    }

    /**
     * @return list<Action>
     */
    public static function actions(): array
    {
        return [
            Action::make('approve')->label(__('admin.reviews.actions.approve'))->color('success')
                ->visible(static fn (Review $record): bool => self::may($record) && in_array($record->status, [ModerationStatus::Pending->value, ModerationStatus::Hidden->value], true))
                ->action(static function (Review $record): void {
                    $actor = self::actor($record);
                    self::run(static fn () => app(ReviewService::class)->moderate($record->public_id, 'approve', null, $actor->id));
                }),
            Action::make('reject')->label(__('admin.reviews.actions.reject'))->color('danger')
                ->visible(static fn (Review $record): bool => self::may($record) && $record->status === ModerationStatus::Pending->value)
                ->schema([ModerationFields::rejectReason()])
                ->action(static function (Review $record, array $data): void {
                    $actor = self::actor($record);
                    self::run(static fn () => app(ReviewService::class)->moderate($record->public_id, 'reject', (string) $data['reason'], $actor->id));
                }),
            Action::make('hide')->label(__('admin.reviews.actions.hide'))
                ->visible(static fn (Review $record): bool => self::may($record) && $record->status === ModerationStatus::Approved->value)
                ->schema(ModerationFields::hideWithCode())
                ->action(static function (Review $record, array $data): void {
                    $actor = self::actor($record);
                    self::run(static fn () => app(ReviewService::class)->moderate($record->public_id, 'hide', ModerationFields::hideText($data), $actor->id));
                }),
            Action::make('removeFromGallery')->label(__('gallery.remove'))->color('gray')->requiresConfirmation()
                ->visible(static fn (Review $record): bool => self::may($record) && $record->status === ModerationStatus::Approved->value && $record->getAttribute('gallery_consent_at') !== null)
                ->action(static function (Review $record): void {
                    $actor = self::actor($record);
                    app(CustomerPhotos::class)->withdraw($record->public_id, $actor->id);
                }),
            Action::make('redact')->label(__('admin_moderation.redact'))->color('gray')
                ->visible(static fn (Review $record): bool => self::may($record))
                ->modalDescription(__('admin_moderation.redact_hint'))
                ->fillForm(static fn (Review $record): array => ['title' => $record->title, 'body' => $record->body, 'remove_photos' => false])
                ->schema([
                    TextInput::make('title')->label(__('admin_moderation.review_title'))->maxLength(150)->rule(static fn (Review $record): MasksOnly => new MasksOnly($record->title)),
                    Textarea::make('body')->label(__('admin_moderation.review_body'))->maxLength(static fn (): int => app(ReviewService::class)->bodyMaxChars())
                        ->rule(static fn (Review $record): MasksOnly => new MasksOnly($record->body)),
                    Toggle::make('remove_photos')->label(__('admin_moderation.remove_photos')),
                ])
                ->action(static function (Review $record, array $data): void {
                    $actor = self::actor($record);
                    app(PublicTextRedaction::class)->review($record->public_id, $data['title'] ?? null, $data['body'] ?? null, (bool) ($data['remove_photos'] ?? false), $actor->id);
                    Notification::make()->title(__('admin_moderation.redacted'))->success()->send();
                }),
            Action::make('reply')->label(__('admin.reviews.actions.reply'))
                ->visible(static fn (Review $record): bool => self::may($record) && $record->status === ModerationStatus::Approved->value)
                // The whole review stands above the reply, which is public and shown in the review's own language.
                ->modalDescription(static fn (Review $record): ?string => $record->body)
                ->schema([Textarea::make('body')->label(__('admin.reviews.reply'))->required()->maxLength(2000)->default(static fn (Review $record): ?string => $record->admin_reply)
                    ->helperText(static fn (Review $record): ?string => filled($record->getAttribute('locale')) ? (string) __('content_language.answer_in', ['language' => LanguageLabel::of((string) $record->getAttribute('locale'), app()->getLocale())]) : null)])
                ->action(static function (Review $record, array $data): void {
                    $actor = self::actor($record);
                    self::run(static fn () => app(ReviewService::class)->reply($record->public_id, (string) $data['body'], $actor->id));
                }),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(Review::query()->where('status', ModerationStatus::Pending->value));
    }

    public static function getPages(): array
    {
        return ['index' => ListReviews::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.review');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.reviews.title');
    }

    private static function approveSelected(): BulkAction
    {
        return QueueBulkAction::make(
            'approveSelected',
            static fn (Model $record): bool => $record instanceof Review && self::may($record) && in_array($record->status, [ModerationStatus::Pending->value, ModerationStatus::Hidden->value], true),
            static function (Model $record): void {
                assert($record instanceof Review);
                app(ReviewService::class)->moderate($record->public_id, 'approve', null, self::actor($record)->id);
            },
            static fn (): bool => (bool) Auth::user()?->can('moderate_reviews'),
            ReviewException::class,
        )->label(__('admin_queue_tables.approve_selected'))->color('success');
    }

    private static function may(Review $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('moderate_reviews') && $user->can('update', $record);
    }

    private static function actor(Review $record): User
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
        } catch (ReviewException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('admin.reviews.updated'))->success()->send();
    }
}
