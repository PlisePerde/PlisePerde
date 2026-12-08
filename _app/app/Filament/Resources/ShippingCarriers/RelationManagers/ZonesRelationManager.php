<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShippingCarriers\RelationManagers;

use App\Filament\Resources\ShippingCarriers\ShippingCarrierResource;
use App\Models\ShippingCarrier;
use App\Models\ShippingCarrierZone;
use App\Services\Cache\RequestMemo;
use App\Services\Localization\TurkishText;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Unique;

/**
 * The zones a carrier serves and its transit time in business days there (KRG-02, KRG-20).
 */
final class ZonesRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'zones';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.shipping.zones');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('zone_id')->label(__('admin.shipping.zone'))->required()
                ->options(static fn (): array => self::zoneNames())
                ->disabled(static fn (?ShippingCarrierZone $record): bool => $record instanceof ShippingCarrierZone)->dehydrated(static fn (?ShippingCarrierZone $record): bool => ! $record instanceof ShippingCarrierZone)
                ->unique(table: 'shipping_carrier_zones', column: 'zone_id', modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('carrier_id', $this->getOwnerRecord()->getKey())),
            Toggle::make('is_active')->label(__('admin.shipping.active'))->default(true)
                ->rule(fn (?ShippingCarrierZone $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    $carrier = $this->getOwnerRecord();

                    if ($record instanceof ShippingCarrierZone && ! $value && $record->is_active && $carrier instanceof ShippingCarrier && $carrier->is_active && ! ShippingCarrierResource::canBeActivated($carrier, $record->zone_id)) {
                        $fail((string) __('admin_shipping_guard.last_zone'));
                    }
                }),
            TextInput::make('transit_min_days')->label(__('admin.shipping.transit_min'))->suffix(__('units.days'))->required()->integer()->minValue(0)->maxValue(60),
            TextInput::make('transit_max_days')->label(__('admin.shipping.transit_max'))->suffix(__('units.days'))->required()->integer()->minValue(0)->maxValue(60)->gte('transit_min_days'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.shipping_zone.one'))
            ->pluralModelLabel((string) __('model_labels.relation.shipping_zone.many'))
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('zone_id')->label(__('admin.shipping.zone'))->formatStateUsing(static fn (int $state): string => self::zoneNames()[$state] ?? (string) $state),
                IconColumn::make('is_active')->label(__('admin.shipping.active'))->boolean(),
                TextColumn::make('transit_min_days')->label(__('admin.shipping.transit'))->state(static fn (ShippingCarrierZone $record): string => __('admin.shipping.days', ['min' => $record->transit_min_days, 'max' => $record->transit_max_days])),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(static fn (ShippingCarrierZone $record): bool => ! DB::table('shipping_rates')->where('carrier_id', $record->carrier_id)->where('zone_id', $record->zone_id)->exists()),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function zoneNames(): array
    {
        // Read once per request however many rows and the form ask for it.
        return app(RequestMemo::class)->remember('shipping-carrier-zone-names', static fn (): array => DB::table('zones')->orderBy('sort_order')->pluck('code_key', 'id')->map(static fn (string $code): string => self::label($code))->all());
    }

    /**
     * Zone codes are ASCII keys ("tr", "eu"); the shared text helper upper-cases them, never a locale-blind built-in.
     */
    private static function label(string $code): string
    {
        return app(TurkishText::class)->upper($code, 'en');
    }
}
