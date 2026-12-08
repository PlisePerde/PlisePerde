<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones;

use App\Filament\Resources\Zones\Pages\EditZone;
use App\Filament\Resources\Zones\Pages\ListZones;
use App\Filament\Resources\Zones\RelationManagers\CountriesRelationManager;
use App\Filament\Resources\Zones\RelationManagers\TaxRulesRelationManager;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\RowLookup;
use App\Models\Zone;
use App\Services\Localization\Locales;
use App\Services\Regions\LiveZoneGuard;
use App\Services\Regions\ZoneAssignments;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Selling zones at /admin/zone/ (docs/06-panels/blueprints/admin-regions-tax-fx.md). Zones are seeded; admins edit them,
 * bind countries and enter VAT rates. A zone cannot go live without a VAT mode, a country and a valid rate (BLG-05, BLG-22).
 */
final class ZoneResource extends Resource
{
    #[\Override]
    protected static ?string $model = Zone::class;

    #[\Override]
    protected static ?string $slug = 'zone';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeEuropeAfrica;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $defaultLocale = app(Locales::class)->default()->code;

        return FormLayout::split($schema, [
            Callout::make(__('order_ops.zone_tax.missing'))->columnSpanFull()->warning()
                ->description(static fn (?Zone $record): string => $record instanceof Zone && ($reason = app(LiveZoneGuard::class)->activationBlocker($record)) !== null ? app(LiveZoneGuard::class)->blockerMessage($record, $reason) : '')
                ->visible(static fn (?Zone $record): bool => $record instanceof Zone && ! $record->is_active && app(LiveZoneGuard::class)->activationBlocker($record) !== null),
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('code_key')->label(__('admin.regions.code'))->disabled()->dehydrated(false),
                TextInput::make('currency_code')->label(__('admin.regions.currency'))->disabled()->dehydrated(false),
                Select::make('tax_mode')->label(__('admin.regions.tax_mode'))->options(['domestic' => __('admin.regions.tax_modes.domestic'), 'exempt' => __('admin.regions.tax_modes.exempt'), 'custom' => __('admin.regions.tax_modes.custom')])->required(static fn (Get $get): bool => (bool) $get('is_active'))->helperText(__('admin.regions.tax_mode_hint'))
                    ->rule(static fn (?Zone $record, Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record, $get): void {
                        if (! $record instanceof Zone || ! $record->is_active || ! (bool) $get('is_active') || ! is_string($value) || $value === $record->tax_mode) {
                            return;
                        }

                        // A live zone may only change to a VAT mode it could have gone live with (BLG-05, BLG-22).
                        $changed = (clone $record)->forceFill(['tax_mode' => $value]);

                        if (($reason = app(LiveZoneGuard::class)->activationBlocker($changed)) !== null) {
                            $fail(app(LiveZoneGuard::class)->blockerMessage($changed, $reason));
                        }
                    }),
                TextInput::make('sort_order')->label(__('admin.regions.sort_order'))->integer()->minValue(0),
                Checkbox::make('confirm_tax_display')->label(__('order_ops.zone_tax.confirm'))->accepted()->dehydrated(false)->columnSpanFull()
                    ->helperText(static fn (Get $get): string => (string) __((bool) $get('prices_include_tax') ? 'order_ops.zone_tax.example_included' : 'order_ops.zone_tax.example_excluded'))
                    ->visible(static fn (?Zone $record, Get $get): bool => $record instanceof Zone && $record->is_active && (bool) $get('prices_include_tax') !== (bool) $record->prices_include_tax)->columnSpanFull(),
            ]),
            TranslationTabs::card(static fn (string $prefix, string $locale): array => [
                TextInput::make($prefix.'.name')->label(__('admin.regions.name'))->maxLength(100)->required($locale === $defaultLocale)->dehydrated(false),
            ]),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('admin.regions.active'))->live()
                    ->rule(static fn (?Zone $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if (! $record instanceof Zone || (bool) $value === $record->is_active) {
                            return;
                        }

                        $reason = $value ? app(LiveZoneGuard::class)->activationBlocker($record) : app(LiveZoneGuard::class)->zoneDeactivationBlocker($record);

                        if ($reason !== null) {
                            $fail(app(LiveZoneGuard::class)->blockerMessage($record, $reason));
                        }
                    }),
                Toggle::make('prices_include_tax')->label(__('order_ops.zone_tax.label'))->helperText(__('order_ops.zone_tax.help'))->live(),
            ]),
            FormLayout::aside(__('form_layout.cards.assignments'), [
                TextEntry::make('assigned_carriers')->label(__('admin.regions.assigned_carriers'))
                    ->state(static fn (?Zone $record): string => $record instanceof Zone ? (implode(', ', app(ZoneAssignments::class)->carriers($record)) ?: (string) __('admin.regions.assigned_none')) : '—'),
                TextEntry::make('assigned_payments')->label(__('admin.regions.assigned_payments'))
                    ->state(static fn (?Zone $record): string => $record instanceof Zone ? (implode(', ', array_map(static fn (string $key): string => (string) __('admin.regions.payment_methods.'.$key), app(ZoneAssignments::class)->paymentMethods($record))) ?: (string) __('admin.regions.assigned_none')) : '—'),
                TextEntry::make('assigned_services')->label(__('admin.regions.assigned_services'))
                    ->state(static fn (?Zone $record): string => $record instanceof Zone ? (implode(', ', array_map(static fn (string $kind): string => (string) __('mail.appointment.kind.'.$kind), app(ZoneAssignments::class)->serviceKinds($record))) ?: (string) __('admin.regions.assigned_none')) : '—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code_key')->label(__('admin.regions.code'))->badge()->searchable(),
                TextColumn::make('name')->label(__('admin.regions.name'))->state(static fn (Zone $record): string => (string) ($record->getAttribute('zone_name') ?? $record->code_key)),
                TextColumn::make('currency_code')->label(__('admin.regions.currency')),
                TextColumn::make('tax_mode')->label(__('admin.regions.tax_mode'))->badge()->placeholder('—')->formatStateUsing(static fn (?string $state): string => $state === null ? '—' : (string) __('admin.regions.tax_modes.'.$state)),
                IconColumn::make('is_active')->label(__('admin.regions.active'))->boolean(),
                TextColumn::make('countries_count')->label(__('admin.regions.countries'))->state(static fn (Zone $record): int => (int) $record->getAttribute('country_total')),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'zone_name' => RowLookup::translated('zone_translations', 'name', 'zone_id', 'zones', 'id', app(Locales::class)->default()->code),
                'country_total' => RowLookup::count('zone_countries', 'zone_id', 'zones'),
            ]))
            ->defaultSort('sort_order')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.regions.active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [CountriesRelationManager::class, TaxRulesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListZones::route('/'), 'edit' => EditZone::route('/{record}/edit')];
    }

    public static function getModelLabel(): string
    {
        return __('admin.regions.zone');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.regions.zones');
    }
}
