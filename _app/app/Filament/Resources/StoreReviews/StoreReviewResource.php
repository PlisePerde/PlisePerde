<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreReviews;

use App\Enums\ModerationStatus;
use App\Exceptions\Reviews\ReviewException;
use App\Filament\Resources\StoreReviews\Pages\ListStoreReviews;
use App\Filament\Resources\StoreReviews\Schemas\StoreReviewInfolist;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\ModerationFields;
use App\Filament\Support\ModerationQueueTabs;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\QueueBulkAction;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\StoreReview;
use App\Models\User;
use App\Rules\MasksOnly;
use App\Services\Localization\LanguageLabel;
use App\Services\Reviews\PublicTextRedaction;
use App\Services\Reviews\StoreReviewService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Store reviews for moderators (docs/06-panels/blueprints/admin-store-review.md). They never reach any schema markup
 * (YRM-33); actions need `moderate_reviews` and `update`, checked again inside.
 */
final class StoreReviewResource extends Resource
{
    #[\Override]
    protected static ?string $model = StoreReview::class;

    #[\Override]
    protected static ?string $slug = 'store-review';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    /** A mark of this many stars or fewer is looked at. */
    private const int LOW_RATING = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order')->label(__('admin.orders.number'))->state(static fn (StoreReview $record): string => (string) $record->getAttribute('order_number'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'order_id', 'orders', 'order_number', $search)),
                TextColumn::make('rating')->label(__('admin.reviews.rating'))->formatStateUsing(static fn (int $state): string => str_repeat('★', $state)),
                ...array_map(static fn (string $part): TextColumn => TextColumn::make($part)->label((string) __('order_ops.store_reviews.'.$part))->placeholder('—')->toggleable(isToggledHiddenByDefault: true), ['delivery_rating', 'communication_rating', 'installation_rating']),
                TextColumn::make('body')->label(__('admin.reviews.body'))->limit(120)->wrap()->placeholder('—')->searchable(),
                TextColumn::make('locale')->label(__('content_language.language'))->badge()->placeholder('—')->formatStateUsing(static fn (string $state): string => LanguageLabel::of($state, app()->getLocale())),
                TextColumn::make('author_display_name')->label(__('admin.reviews.author'))->searchable(),
                TextColumn::make('source')->label(__('admin.reviews.source'))->badge()->placeholder('—')->formatStateUsing(static fn (string $state): string => in_array($state, ['google_maps', 'owner'], true) ? (string) __('store.store_reviews.source_'.$state) : $state),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('customer.reviews.statuses.'.$state)),
                TextColumn::make('created_at')->label(__('admin.stock.when'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'order_number' => RowLookup::value('orders', 'order_number', 'store_reviews', 'order_id'),
            ]))
            ->defaultSort(static fn (Builder $query, ListStoreReviews $livewire): Builder => ModerationQueueTabs::order($query, $livewire->activeTab))
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(ModerationStatus::class)),
                SelectFilter::make('rating')->label(__('admin.reviews.rating'))->options(array_combine(range(1, 5), array_map(static fn (int $stars): string => str_repeat('★', $stars), range(1, 5)))),
                Filter::make('low_part')->label(__('order_ops.store_reviews.low'))->toggle()
                    ->query(static function (Builder $query): Builder {
                        $query->getQuery()->where(static function (\Illuminate\Database\Query\Builder $any): void {
                            foreach (['rating', 'delivery_rating', 'communication_rating', 'installation_rating'] as $column) {
                                $any->orWhere('store_reviews.'.$column, '<=', self::LOW_RATING);
                            }
                        });

                        return $query;
                    }),
            ])
            ->toolbarActions([BulkActionGroup::make([self::approveSelected()])])
            ->recordActions([
                ViewAction::make(),
                self::action('approve', ['pending', 'hidden'], 'success'),
                self::action('reject', ['pending'], 'danger'),
                self::action('hide', ['approved'], 'gray'),
                self::redact(),
                self::reply(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StoreReviewInfolist::configure($schema);
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(StoreReview::query()->where('status', ModerationStatus::Pending->value));
    }

    public static function getPages(): array
    {
        return ['index' => ListStoreReviews::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.store_review');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.store_reviews.title');
    }

    /**
     * @param  list<string>  $from
     */
    private static function action(string $name, array $from, string $color): Action
    {
        $action = Action::make($name)->label(__('admin.reviews.actions.'.$name))->color($color);

        if ($name === 'reject') {
            $action->schema([ModerationFields::rejectReason()]);
        } elseif ($name === 'hide') {
            $action->schema([ModerationFields::hideReason()]);
        }

        return $action
            ->visible(static fn (StoreReview $record): bool => self::may($record) && in_array($record->status, $from, true))
            ->action(static function (StoreReview $record, array $data) use ($name): void {
                $user = Auth::user();
                abort_unless($user instanceof User && self::may($record), 403);

                try {
                    app(StoreReviewService::class)->moderate($record->public_id, $name, $user->id, isset($data['reason']) ? (string) $data['reason'] : null);
                    Notification::make()->title(__('admin.reviews.updated'))->success()->send();
                } catch (ReviewException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();
                }
            });
    }

    private static function reply(): Action
    {
        return Action::make('reply')->label(__('admin.reviews.actions.reply'))
            ->visible(static fn (StoreReview $record): bool => self::may($record) && $record->status === ModerationStatus::Approved->value)
            ->modalDescription(static fn (StoreReview $record): ?string => $record->body)
            ->schema([Textarea::make('body')->label(__('admin.reviews.reply'))->required()->maxLength(2000)->default(static fn (StoreReview $record): ?string => $record->getAttribute('admin_reply'))
                ->helperText(static fn (StoreReview $record): ?string => filled($record->getAttribute('locale')) ? (string) __('content_language.answer_in', ['language' => LanguageLabel::of((string) $record->getAttribute('locale'), app()->getLocale())]) : null)])
            ->action(static function (StoreReview $record, array $data): void {
                $user = Auth::user();
                abort_unless($user instanceof User && self::may($record), 403);

                try {
                    app(StoreReviewService::class)->reply($record->public_id, (string) $data['body'], $user->id);
                    Notification::make()->title(__('admin.reviews.updated'))->success()->send();
                } catch (ReviewException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();
                }
            });
    }

    private static function redact(): Action
    {
        return Action::make('redact')->label(__('admin_moderation.redact'))->color('gray')
            ->visible(static fn (StoreReview $record): bool => self::may($record))
            ->modalDescription(__('admin_moderation.redact_hint'))
            ->fillForm(static fn (StoreReview $record): array => ['body' => $record->body])
            ->schema([Textarea::make('body')->label(__('admin_moderation.review_body'))->maxLength(config()->integer('reviews.store_review_body_max_chars'))->rule(static fn (StoreReview $record): MasksOnly => new MasksOnly($record->body))])
            ->action(static function (StoreReview $record, array $data): void {
                $user = Auth::user();
                abort_unless($user instanceof User && self::may($record), 403);
                app(PublicTextRedaction::class)->storeReview($record->public_id, $data['body'] ?? null, $user->id);
                Notification::make()->title(__('admin_moderation.redacted'))->success()->send();
            });
    }

    private static function approveSelected(): BulkAction
    {
        return QueueBulkAction::make(
            'approveSelected',
            static fn (Model $record): bool => $record instanceof StoreReview && self::may($record) && in_array($record->status, [ModerationStatus::Pending->value, ModerationStatus::Hidden->value], true),
            static function (Model $record): void {
                assert($record instanceof StoreReview);
                $user = Auth::user();
                abort_unless($user instanceof User && self::may($record), 403);
                app(StoreReviewService::class)->moderate($record->public_id, 'approve', $user->id);
            },
            static fn (): bool => (bool) Auth::user()?->can('moderate_reviews'),
            ReviewException::class,
        )->label(__('admin_queue_tables.approve_selected'))->color('success');
    }

    private static function may(StoreReview $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('moderate_reviews') && $user->can('update', $record);
    }
}
