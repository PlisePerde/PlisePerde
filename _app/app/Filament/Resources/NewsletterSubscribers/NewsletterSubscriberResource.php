<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Resources\IysErrors\IysErrorResource;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Support\MaskedAddress;
use App\Models\NewsletterSubscriber;
use App\Services\Identity\EmailKey;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Newsletter subscribers at /admin/newsletter-subscriber/ (blueprint admin-subscribers §2): the current choice of everyone who
 * confirmed the form, with the İYS sync state. Read only; the header exports the sendable or suppressed list.
 */
final class NewsletterSubscriberResource extends Resource
{
    private const array ACTIONS = ['granted', 'withdrawn'];

    public const array SYNC_STATUSES = ['pending', 'synced', 'failed', 'not_applicable'];

    #[\Override]
    protected static ?string $model = NewsletterSubscriber::class;

    #[\Override]
    protected static ?string $slug = 'newsletter-subscriber';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('recipient_key')->label(__('admin_lists.email'))->formatStateUsing(static fn (string $state): ?string => MaskedAddress::of($state))
                    // Only the whole address finds a row: a partial search would let the masked list be read out piece by piece.
                    ->searchable(
                        condition: static fn (): bool => (bool) Auth::user()?->can('view_personal_data'),
                        query: static function (Builder $query, string $search): Builder {
                            SubscriberSearchAudit::record($search);

                            return $query->tap(static fn (Builder $rows) => $rows->getQuery()->where('consents.recipient_key', EmailKey::of(trim($search))));
                        },
                    ),
                TextColumn::make('action')->label(__('admin_common.status'))->badge()->color(static fn (string $state): string => $state === 'granted' ? 'success' : 'gray')->formatStateUsing(static fn (string $state): string => __('admin_lists.consent_actions.'.$state)),
                TextColumn::make('source')->label(__('admin_lists.source'))->badge()->formatStateUsing(static fn (string $state): string => trans()->has('order_ops.consent_sources.'.$state) ? (string) __('order_ops.consent_sources.'.$state) : $state)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('occurred_at')->label(__('admin_lists.changed_at'))->dateTime()->sortable(),
                TextColumn::make('iys_sync_status')->label(__('admin_lists.iys_status'))->badge()->formatStateUsing(static fn (string $state): string => __('admin_lists.iys_statuses.'.$state))
                    ->color(static fn (string $state): ?string => $state === 'failed' ? 'danger' : null)
                    ->url(static fn (string $state): ?string => $state === 'failed' && IysErrorResource::canViewAny() ? IysErrorResource::getUrl('index') : null),
                TextColumn::make('iys_synced_at')->label(__('admin_lists.iys_synced_at'))->dateTime()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->recordActions([ConsentHistoryActions::history(), ConsentHistoryActions::exportEvidence(), WithdrawConsentAction::make()])
            ->filters([
                SelectFilter::make('action')->label(__('admin_common.status'))->options(static fn (): array => collect(self::ACTIONS)->mapWithKeys(static fn (string $action): array => [$action => __('admin_lists.consent_actions.'.$action)])->all()),
                SelectFilter::make('iys_sync_status')->label(__('admin_lists.iys_status'))->options(static fn (): array => collect(self::SYNC_STATUSES)->mapWithKeys(static fn (string $status): array => [$status => __('admin_lists.iys_statuses.'.$status)])->all()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListNewsletterSubscribers::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('admin_lists.newsletter_subscriber');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin_lists.newsletter_subscribers');
    }
}
