<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotFoundHits;

use App\Exceptions\Routing\RedirectLoopException;
use App\Filament\Resources\NotFoundHits\Pages\ListNotFoundHits;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Support\ShopDayRange;
use App\Models\NotFoundHit;
use App\Models\Redirect;
use App\Models\User;
use App\Rules\OpensOrRedirects;
use App\Rules\SitePath;
use App\Services\Seo\NotFoundHitResolution;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * 404 report (docs/06-panels/blueprints/admin-not-found-report.md, SEO-44): the most requested missing paths first, one click
 * to make a 301, or to mark a row as not worth fixing. Rows hold counters only.
 */
final class NotFoundHitResource extends Resource
{
    #[\Override]
    protected static ?string $model = NotFoundHit::class;

    #[\Override]
    protected static ?string $slug = 'not-found-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label(__('admin.not_found.path'))->searchable()->wrap(),
                TextColumn::make('locale')->label(__('admin.redirects.locale'))->placeholder('—'),
                TextColumn::make('hit_count')->label(__('admin.not_found.hits'))->numeric()->sortable(),
                TextColumn::make('bot_hit_count')->label(__('admin.not_found.bot_hits'))->numeric()->sortable(),
                TextColumn::make('last_referrer_host')->label(__('admin.not_found.referrer'))->placeholder('—')->searchable(),
                TextColumn::make('last_seen_at')->label(__('admin.redirects.last_hit'))->dateTime()->sortable(),
                TextColumn::make('resolution')->label(__('admin_common.status'))->badge()
                    ->state(static fn (NotFoundHit $record): string => self::resolution($record))
                    ->formatStateUsing(static fn (string $state): string => (string) __('order_ops.links.resolutions.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        'open' => 'warning', 'redirected' => 'success', default => 'gray'
                    })
                    ->url(static fn (NotFoundHit $record): ?string => self::redirectUrl($record)),
            ])
            ->defaultSort('hit_count', 'desc')
            ->filters([
                TernaryFilter::make('resolved')->label(__('admin.not_found.resolved'))->queries(
                    true: static fn (Builder $query): Builder => $query->whereNotNull('resolved_at'),
                    false: static fn (Builder $query): Builder => $query->whereNull('resolved_at'),
                    blank: static fn (Builder $query): Builder => $query,
                )->default(false),
                Filter::make('human_only')->label(__('admin_queue_tables.excluding_bots'))->toggle()->query(static fn (Builder $query): Builder => $query->whereRaw('hit_count > 0')),
                Filter::make('period')->label(__('admin_queue_tables.period'))
                    ->schema([DatePicker::make('from')->label(__('admin_queue_tables.from')), DatePicker::make('until')->label(__('admin_queue_tables.until'))])
                    ->query(static fn (Builder $query, array $data): Builder => ShopDayRange::apply($query, 'last_seen_at', $data['from'] ?? null, $data['until'] ?? null))
                    ->indicateUsing(static fn (array $data): array => array_values(array_filter([
                        filled($data['from'] ?? null) ? __('admin_queue_tables.from').': '.$data['from'] : null,
                        filled($data['until'] ?? null) ? __('admin_queue_tables.until').': '.$data['until'] : null,
                    ]))),
            ])
            ->toolbarActions([BulkActionGroup::make([self::dismissBulkAction()])])
            ->recordActions([
                Action::make('redirect')->label(__('admin.not_found.make_redirect'))
                    // A path only bots ask for never suggests a redirect (error-empty-states.md §7).
                    ->visible(static fn (NotFoundHit $record): bool => $record->hit_count > 0 && app(NotFoundHitResolution::class)->isOpen($record) && self::may($record))
                    ->schema([
                        Radio::make('kind')->label(__('order_ops.links.kind'))->options(['moved' => __('order_ops.links.moved'), 'gone' => __('order_ops.links.gone')])->default('moved')->required()->live(),
                        TextInput::make('target')->label(__('admin.redirects.target'))->required()->maxLength(512)->rule(new SitePath)->rule(new OpensOrRedirects)
                            ->visible(static fn (Get $get): bool => $get('kind') !== 'gone'),
                    ])
                    ->action(static function (NotFoundHit $record, array $data): void {
                        $user = Auth::user();
                        abort_unless($user instanceof User && self::may($record), 403);

                        try {
                            ($data['kind'] ?? 'moved') === 'gone'
                                ? app(NotFoundHitResolution::class)->gone($record, $user)
                                : app(NotFoundHitResolution::class)->redirect($record, (string) $data['target'], $user);
                        } catch (RedirectLoopException $exception) {
                            Notification::make()->title($exception->userMessage())->danger()->send();

                            return;
                        }

                        Notification::make()->title(__('admin.not_found.redirect_made'))->success()->send();
                    }),
                Action::make('reopen')->label(__('order_ops.links.reopen'))->color('gray')->requiresConfirmation()
                    ->visible(static fn (NotFoundHit $record): bool => self::resolution($record) === 'dismissed' && self::may($record))
                    ->action(static function (NotFoundHit $record): void {
                        $user = Auth::user();
                        abort_unless($user instanceof User && self::may($record), 403);
                        app(NotFoundHitResolution::class)->reopen($record, $user);
                    }),
                Action::make('dismiss')->label(__('admin.not_found.dismiss'))
                    ->visible(static fn (NotFoundHit $record): bool => app(NotFoundHitResolution::class)->isOpen($record) && self::may($record))
                    ->requiresConfirmation()
                    ->action(static function (NotFoundHit $record): void {
                        $user = Auth::user();
                        abort_unless($user instanceof User && self::may($record), 403);
                        app(NotFoundHitResolution::class)->dismiss($record, $user);
                    }),
            ]);
    }

    private static function resolution(NotFoundHit $record): string
    {
        return match (true) {
            $record->resolved_at === null => 'open',
            $record->getAttribute('redirect_id') !== null => 'redirected',
            default => 'dismissed',
        };
    }

    private static function redirectUrl(NotFoundHit $record): ?string
    {
        $redirect = $record->getAttribute('redirect_id') === null ? null : Redirect::query()->find($record->getAttribute('redirect_id'));

        return $redirect instanceof Redirect && RedirectResource::canEdit($redirect) ? RedirectResource::getUrl('edit', ['record' => $redirect]) : null;
    }

    public static function getPages(): array
    {
        return ['index' => ListNotFoundHits::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.not_found_hit');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.not_found.title');
    }

    private static function dismissBulkAction(): BulkAction
    {
        return BulkAction::make('dismissSelected')->label(__('admin_queue_tables.dismiss_selected'))
            ->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => (bool) Auth::user()?->can('Update:NotFoundHit'))
            ->action(static function (Collection $records): void {
                $user = Auth::user();
                $dismissed = 0;

                foreach ($records as $record) {
                    if (! $record instanceof NotFoundHit || ! $user instanceof User || ! self::may($record)) {
                        continue;
                    }

                    $dismissed += (int) app(NotFoundHitResolution::class)->dismiss($record, $user);
                }

                Notification::make()->title(__('admin_queue_tables.dismissed', ['count' => $dismissed]))->success()->send();
            });
    }

    private static function may(NotFoundHit $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('update', $record);
    }
}
