<?php

declare(strict_types=1);

namespace App\Filament\Resources\BackInStockSubscriptions;

use App\Filament\Resources\BackInStockSubscriptions\Pages\ListBackInStockSubscriptions;
use App\Filament\Resources\BackInStockSubscriptions\Pages\ListStockDemand;
use App\Filament\Support\MaskedAddress;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\BackInStockSubscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Automations\BackInStockService;
use App\Services\Identity\EmailKey;
use App\Services\Localization\Locales;
use App\Services\Orders\OrderLineChoices;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Back-in-stock subscriptions at /admin/back-in-stock-subscription/ (blueprint admin-subscribers §1): read only; the shop manages them.
 */
final class BackInStockSubscriptionResource extends Resource
{
    private const array STATUSES = ['pending_confirmation', 'active', 'notified', 'cancelled'];

    #[\Override]
    protected static ?string $model = BackInStockSubscription::class;

    #[\Override]
    protected static ?string $slug = 'back-in-stock-subscription';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_label')->label(__('admin_lists.product'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'product_id', 'product_translations', 'name', $search, 'product_id'))
                    ->description(static fn (BackInStockSubscription $record): ?string => self::wanted($record)),
                TextColumn::make('recipient_key')->label(__('admin_lists.email'))->formatStateUsing(static fn (string $state): ?string => MaskedAddress::of($state))
                    // Only the whole address finds a person: a part of it would let anyone with the screen browse addresses.
                    ->searchable(query: static fn (Builder $query, string $search): Builder => self::whereExactAddress($query, $search), isGlobal: true),
                TextColumn::make('locale')->label(__('admin_lists.language'))->badge(),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => __('admin_lists.subscription_statuses.'.$state)),
                TextColumn::make('closed_reason')->label(__('order_ops.stock_alert.closed_reason'))->placeholder('—')->toggleable()
                    ->formatStateUsing(static fn (string $state): string => trans()->has('order_ops.stock_alert.reasons.'.$state) ? (string) __('order_ops.stock_alert.reasons.'.$state) : $state),
                TextColumn::make('created_at')->label(__('admin_lists.requested_at'))->dateTime()->sortable(),
                TextColumn::make('confirmed_at')->label(__('admin_lists.confirmed_at'))->dateTime()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notified_at')->label(__('admin_lists.notified_at'))->dateTime()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->select($query->getModel()->getTable().'.*')->addSelect([
                'product_label' => RowLookup::translated('product_translations', 'name', 'product_id', 'back_in_stock_subscriptions', 'product_id', app(Locales::class)->default()->code),
                'sku_key' => DB::table('product_variants')->select('sku_key')->whereColumn('product_variants.id', 'back_in_stock_subscriptions.variant_id')->limit(1),
            ]))
            ->recordActions([self::cancelAction()])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(static fn (): array => collect(self::STATUSES)->mapWithKeys(static fn (string $status): array => [$status => __('admin_lists.subscription_statuses.'.$status)])->all()),
            ]);
    }

    /**
     * What exactly the person waits for: the variant, the size and the chosen options.
     */
    private static function wanted(BackInStockSubscription $record): ?string
    {
        $configuration = $record->getAttribute('configuration');
        $configuration = is_string($configuration) ? (array) json_decode($configuration, true) : (array) $configuration;
        $variant = $record->getAttribute('variant_id');
        $parts = array_filter([
            is_string($record->getAttribute('sku_key')) ? $record->getAttribute('sku_key') : null,
            is_numeric($configuration['width_mm'] ?? null) && is_numeric($configuration['height_mm'] ?? null) ? $configuration['width_mm'].' × '.$configuration['height_mm'].' mm' : null,
            app(OrderLineChoices::class)->describeChoices(array_values((array) ($configuration['option_ids'] ?? [])), $variant === null ? null : (int) $variant) ?: null,
        ]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * @param  Builder<BackInStockSubscription>  $query
     * @return Builder<BackInStockSubscription>
     */
    private static function whereExactAddress(Builder $query, string $search): Builder
    {
        if (! Auth::user()?->can('view_personal_data') || filter_var(trim($search), FILTER_VALIDATE_EMAIL) === false) {
            $query->getQuery()->whereRaw('1 = 0');

            return $query;
        }

        $query->getQuery()->where('back_in_stock_subscriptions.recipient_key', EmailKey::of(trim($search)));

        return $query;
    }

    private static function cancelAction(): Action
    {
        $open = ['pending_confirmation', 'active'];
        $may = static fn (BackInStockSubscription $record): bool => in_array($record->getAttribute('status'), $open, true) && (bool) Auth::user()?->can('cancel_stock_subscription') && (bool) Auth::user()->can('viewAny', BackInStockSubscription::class);

        return Action::make('cancelSubscription')->label(__('order_ops.stock_alert.cancel'))->color('danger')->requiresConfirmation()
            ->visible($may)
            ->schema([Textarea::make('reason')->label(__('order_ops.stock_alert.cancel_reason'))->required()->maxLength(500)])
            ->action(static function (BackInStockSubscription $record, array $data) use ($may): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $may($record), 403);
                $done = app(BackInStockService::class)->cancelByStaff((string) $record->getAttribute('public_id'));

                if ($done) {
                    // The address is not written: the subscription id says which row it was.
                    app(AuditLogger::class)->record('customers', 'stock_subscription_cancelled', 'Back in stock subscription cancelled by staff', ['subscription' => $record->getAttribute('public_id'), 'reason' => (string) $data['reason']], $record, $actor);
                }

                $notification = Notification::make()->title(__('order_ops.stock_alert.'.($done ? 'cancelled' : 'already_closed')));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListBackInStockSubscriptions::route('/'), 'demand' => ListStockDemand::route('/demand')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('admin_lists.stock_alert');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin_lists.stock_alerts');
    }
}
