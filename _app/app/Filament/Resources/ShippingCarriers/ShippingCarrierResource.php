<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShippingCarriers;

use App\Filament\Resources\ShippingCarriers\Pages\EditShippingCarrier;
use App\Filament\Resources\ShippingCarriers\Pages\ListShippingCarriers;
use App\Filament\Resources\ShippingCarriers\RelationManagers\RatesRelationManager;
use App\Filament\Resources\ShippingCarriers\RelationManagers\ZonesRelationManager;
use App\Filament\Schemas\FormLayout;
use App\Models\ShippingCarrier;
use App\Services\Shipping\TrackingLink;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

/**
 * Carrier rules at /admin/shipping-rule/ (docs/06-panels/blueprints/admin-shipping-rule.md). The five carriers are seeded;
 * admins edit and activate them and manage their zones and price tiers. A carrier is never created or deleted.
 */
final class ShippingCarrierResource extends Resource
{
    #[\Override]
    protected static ?string $model = ShippingCarrier::class;

    #[\Override]
    protected static ?string $slug = 'shipping-rule';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            Callout::make(static fn (?ShippingCarrier $record): string => (string) __($record instanceof ShippingCarrier && self::readiness($record) === 'no_rate' ? 'admin.shipping.activation_needs_rate' : 'admin.shipping.activation_needs_rows'))
                ->warning()->visible(static fn (?ShippingCarrier $record): bool => $record instanceof ShippingCarrier && in_array(self::readiness($record), ['no_zone', 'no_rate'], true)),
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('name')->label(__('admin.shipping.name'))->required()->maxLength(100),
                TextInput::make('code_key')->label(__('admin.shipping.code'))->disabled()->dehydrated(false),
            ]),
            FormLayout::switches(__('form_layout.cards.options'), [
                Toggle::make('is_active')->label(__('admin.shipping.active'))
                    ->rule(static fn (?ShippingCarrier $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if ($value && $record instanceof ShippingCarrier && ! self::canBeActivated($record)) {
                            $fail((string) __('admin.shipping.activation_needs_rows'));
                        }
                    }),
                Toggle::make('supports_cod')->label(__('admin.shipping.supports_cod')),
            ]),
            FormLayout::card(__('form_layout.cards.limits'), [
                TextInput::make('desi_divisor')->label(__('admin.shipping.desi_divisor'))->integer()
                    ->minValue(config()->integer('settings_limits.shipping.desi_divisor.min'))->maxValue(config()->integer('settings_limits.shipping.desi_divisor.max'))
                    ->helperText(__('admin.shipping.desi_divisor_hint')),
                Select::make('rounding')->label(__('admin.shipping.rounding'))->required()->options([
                    'ceil_integer' => __('admin.shipping.rounding_options.ceil_integer'),
                    'ceil_half' => __('admin.shipping.rounding_options.ceil_half'),
                    'none' => __('admin.shipping.rounding_options.none'),
                ]),
                TextInput::make('max_length_mm')->label(__('admin.shipping.max_length'))->integer()->minValue(1),
                TextInput::make('max_weight_g')->label(__('admin.shipping.max_weight'))->integer()->minValue(1),
                Select::make('tracking_method')->label(__('admin.shipping.tracking_method'))->required()->options([
                    'none' => __('admin.shipping.tracking_options.none'),
                    'poll' => __('admin.shipping.tracking_options.poll'),
                    'webhook' => __('admin.shipping.tracking_options.webhook'),
                ]),
                TextInput::make('tracking_url_template')->label(__('admin.shipping.tracking_url'))->maxLength(255)
                    ->regex('/^https:\/\//i')->validationMessages(['regex' => (string) __('admin.shipping.tracking_url_https')])
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value !== null && $value !== '' && ! str_contains((string) $value, TrackingLink::PLACEHOLDER)) {
                            $fail((string) __('admin.shipping.tracking_url_placeholder'));
                        }
                    })->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.shipping.name'))->searchable()->weight(FontWeight::Medium)
                    ->description(static fn (ShippingCarrier $record): string => implode(' · ', array_filter([$record->code_key, $record->supports_cod ? (string) __('admin.shipping.cod_short') : null]))),
                TextColumn::make('readiness')->label(__('admin.shipping.status'))->badge()
                    ->state(static fn (ShippingCarrier $record): string => self::readiness($record))
                    ->formatStateUsing(static fn (string $state): string => (string) __('admin.shipping.states.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'ready' => 'info',
                        default => 'warning',
                    }),
                TextColumn::make('zone_names')->label(__('admin.shipping.zones'))->badge()->color('gray')->placeholder('—')
                    ->state(static fn (ShippingCarrier $record): array => array_values(array_intersect_key(ZonesRelationManager::zoneNames(), array_flip(self::activeZoneIds($record))))),
                TextColumn::make('rates_count')->label(__('admin.shipping.rate_rows'))->counts('rates')->numeric(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.shipping.active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    /**
     * What the list says about a carrier: live, ready to be switched on, or what it still lacks. The custom carrier needs no
     * price table (KRG-13), so it never lacks a rate.
     *
     * @return 'active'|'ready'|'no_zone'|'no_rate'
     */
    public static function readiness(ShippingCarrier $carrier): string
    {
        if ($carrier->is_active) {
            return 'active';
        }

        if (self::activeZoneIds($carrier) === []) {
            return 'no_zone';
        }

        return self::canBeActivated($carrier) ? 'ready' : 'no_rate';
    }

    /**
     * The order of the carriers is the order the payment page offers them in (ShippingQuoter); whoever may edit a carrier may set it,
     * no separate reorder permission is granted for six seeded rows.
     */
    public static function canReorder(): bool
    {
        return auth()->user()?->can('Update:ShippingCarrier') === true;
    }

    /**
     * @return list<int>
     */
    private static function activeZoneIds(ShippingCarrier $carrier, ?int $exceptZoneId = null): array
    {
        return array_values(DB::table('shipping_carrier_zones')->where('carrier_id', $carrier->id)->where('is_active', true)
            ->when($exceptZoneId !== null, static fn ($query) => $query->where('zone_id', '!=', $exceptZoneId))->pluck('zone_id')->map(static fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * A carrier may go live once it serves at least one zone and has a price there; the custom carrier needs no price table
     * because its fee is the "oversize fee" setting (KRG-13). `$exceptZoneId` asks whether it still could once that zone is closed.
     */
    public static function canBeActivated(ShippingCarrier $carrier, ?int $exceptZoneId = null): bool
    {
        $zones = self::activeZoneIds($carrier, $exceptZoneId);

        if ($zones === []) {
            return false;
        }

        return $carrier->code_key === ShippingCarrier::CUSTOM_CODE || DB::table('shipping_rates')->where('carrier_id', $carrier->id)->whereIn('zone_id', $zones)->exists();
    }

    public static function getRelations(): array
    {
        return [ZonesRelationManager::class, RatesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShippingCarriers::route('/'),
            'edit' => EditShippingCarrier::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.shipping_carrier');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.shipping.rules');
    }
}
