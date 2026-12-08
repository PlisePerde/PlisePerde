<?php

declare(strict_types=1);

namespace App\Filament\Resources\SuppressedAddresses;

use App\Enums\MessageChannel;
use App\Filament\Resources\SuppressedAddresses\Pages\CreateSuppressedAddress;
use App\Filament\Resources\SuppressedAddresses\Pages\ListSuppressedAddresses;
use App\Filament\Schemas\FormLayout;
use App\Models\SuppressedAddress;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\NotificationTemplates;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Do-not-contact list at /admin/notification-suppression/: bounced, complaining, unsubscribed or manually added recipients.
 * Entries are permanent (no edit, no delete); the address is shown masked.
 */
final class SuppressedAddressResource extends Resource
{
    #[\Override]
    protected static ?string $model = SuppressedAddress::class;

    #[\Override]
    protected static ?string $slug = 'notification-suppression';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            Callout::make(__('order_ops.suppression.permanent'))->warning()->columnSpanFull(),
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('channel')->label(__('admin.notifications.channel'))->required()->live()->options(collect(MessageChannel::cases())->mapWithKeys(static fn (MessageChannel $channel): array => [$channel->value => (string) __('admin_customer.channels.'.$channel->value)])->all()),
                TextInput::make('address')->label(__('admin.notifications.address'))->required()->maxLength(254)->dehydrated(false)
                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if (app(ConsentPreferences::class)->recipientKey((string) $get('channel'), (string) $value) === null) {
                            $fail((string) __('admin.notifications.address_invalid'));
                        }
                    }),
                Textarea::make('why')->label(__('order_ops.suppression.why'))->helperText(__('order_ops.suppression.why_hint'))->required()->maxLength(500)->dehydrated(false)->columnSpanFull(),
                Checkbox::make('confirm_permanent')->label(__('order_ops.suppression.confirm'))->accepted()->dehydrated(false)->columnSpanFull()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('channel')->label(__('admin.notifications.channel'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin_customer.channels.'.$state)),
                TextColumn::make('address_key')->label(__('admin.notifications.recipient'))->formatStateUsing(static fn (string $state): string => NotificationTemplates::mask($state))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereIn('address_key', self::searchKeys($search))),
                TextColumn::make('reason')->label(__('admin.notifications.reason'))->badge()->formatStateUsing(static fn (string $state): string => self::reasonLabel($state)),
                TextColumn::make('created_at')->label(__('admin.notifications.when'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('channel')->label(__('admin.notifications.channel'))->options(collect(MessageChannel::cases())->mapWithKeys(static fn (MessageChannel $channel): array => [$channel->value => (string) __('admin_customer.channels.'.$channel->value)])->all()),
                SelectFilter::make('reason')->label(__('admin.notifications.reason'))->options(static fn (): array => DB::table('suppression_list')->distinct()->orderBy('reason')->pluck('reason')->mapWithKeys(static fn (mixed $reason): array => [(string) $reason => self::reasonLabel((string) $reason)])->all()),
            ])
            ->defaultSort('created_at', 'desc');
    }

    private static function reasonLabel(string $reason): string
    {
        $key = 'order_ops.suppression.reasons.'.$reason;

        return trans()->has($key) ? (string) __($key) : $reason;
    }

    public static function getPages(): array
    {
        return ['index' => ListSuppressedAddresses::route('/'), 'create' => CreateSuppressedAddress::route('/create')];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.suppressed_address');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.notifications.suppression');
    }

    /**
     * The stored key is the normalised address, so a search matches a whole address of any channel, never a fragment of one.
     *
     * @return list<string>
     */
    private static function searchKeys(string $search): array
    {
        $preferences = app(ConsentPreferences::class);

        return array_values(array_filter(array_map(static fn (MessageChannel $channel): ?string => $preferences->recipientKey($channel->value, $search), MessageChannel::cases())));
    }
}
