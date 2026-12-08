<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShippingCarriers\RelationManagers;

use App\Exceptions\Shipping\RateTierException;
use App\Filament\Resources\ShippingCarriers\RateTrialAction;
use App\Filament\Schemas\MilliInput;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\RowLookup;
use App\Models\ShippingCarrier;
use App\Models\ShippingRate;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Shipping\RateCopy;
use App\Services\Shipping\RateCoverage;
use App\Services\Shipping\RateSaver;
use App\Services\Shipping\RateTable;
use App\Services\Shipping\RateTierForm;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * A carrier's price tiers per zone (KRG-15). Tiers are typed as decimals (desi, kg, lira) and stored as thousandths and kuruş;
 * RateTierGuard rejects overlapping tiers on the stored values, before anything is written (SKR-03, SKR-04).
 */
final class RatesRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'rates';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.shipping.rates');
    }

    public function form(Schema $schema): Schema
    {
        $tiered = static fn (Get $get): bool => $get('basis') !== 'fixed';

        return $schema->components([
            // The currency is the zone's own and is set on save from the zone (admin-shipping-rule blueprint).
            Select::make('zone_id')->label(__('admin.shipping.zone'))->required()->live()
                ->options(fn (): array => $this->activeZones()),
            Select::make('basis')->label(__('admin.shipping.basis'))->required()->live()->default('chargeable_desi')->options([
                'chargeable_desi' => __('admin.shipping.basis_options.chargeable_desi'),
                'weight' => __('admin.shipping.basis_options.weight'),
                'fixed' => __('admin.shipping.basis_options.fixed'),
            ]),
            MilliInput::make('range_from_milli')->label(__('admin.shipping.range_from'))->visible($tiered)->required($tiered)->suffix(static fn (Get $get): string => (string) __('order_ops.rates.units.'.($get('basis') === 'weight' ? 'weight' : 'chargeable_desi'))),
            MilliInput::make('range_to_milli')->label(__('admin.shipping.range_to'))->visible($tiered)->required($tiered)->suffix(static fn (Get $get): string => (string) __('order_ops.rates.units.'.($get('basis') === 'weight' ? 'weight' : 'chargeable_desi')))
                ->helperText(__('order_ops.rates.basis_help')),
            MinorUnitInput::make('amount_minor')->label(__('admin.shipping.amount'))->required(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.shipping_rate.one'))
            ->pluralModelLabel((string) __('model_labels.relation.shipping_rate.many'))
            ->recordTitleAttribute('id')
            ->description(fn (): ?string => implode(' ', app(RateCoverage::class)->sentences($this->carrierId())) ?: null)
            ->columns([
                TextColumn::make('zone_id')->label(__('admin.shipping.zone'))->formatStateUsing(static fn (ShippingRate $record): string => self::zoneName((int) $record->getAttribute('zone_id'), (string) $record->getAttribute('zone_code'))),
                TextColumn::make('basis')->label(__('admin.shipping.basis'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.shipping.basis_options.'.$state))
                    // A row of another basis than the one the quote uses has no effect, and says so (DH-03).
                    ->description(static fn (ShippingRate $record): ?string => app(RateTable::class)->basisOf((int) $record->getAttribute('carrier_id'), (int) $record->getAttribute('zone_id'), $record->currency_code) === $record->getAttribute('basis') ? null : (string) __('order_ops.rates.ignored')),
                TextColumn::make('range_to_milli')->label(__('admin.shipping.range'))->state(static fn (ShippingRate $record): string => $record->range_to_milli === null ? '—' : RateTierForm::fromMilli((int) $record->range_from_milli).'–'.RateTierForm::fromMilli((int) $record->range_to_milli)),
                TextColumn::make('amount_minor')->label(__('admin.shipping.amount'))->state(static fn (ShippingRate $record): string => MinorUnitInput::format($record->amount_minor).' '.$record->currency_code),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['zone_code' => RowLookup::value('zones', 'code_key', 'shipping_rates', 'zone_id')])->orderBy('zone_id')->orderBy('basis')->orderBy('range_to_milli'))
            ->headerActions([
                RateTrialAction::make($this->carrierId(...), $this->activeZones(...)),
                $this->copyRatesAction(),
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data): array => $this->withCurrency($data))
                    ->using(fn (CreateAction $action, array $data): ShippingRate => $this->store($action, $data, null))
                    ->after(fn () => $this->warnAboutGaps()),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(fn (array $data): array => $this->withCurrency($data))
                    ->using(fn (EditAction $action, array $data, ShippingRate $record): ShippingRate => $this->store($action, $data, $record))
                    ->after(fn () => $this->warnAboutGaps()),
                DeleteAction::make()->before(fn (DeleteAction $action, ShippingRate $record) => $this->keepActiveCarrierPriced($action, $record))
                    ->after(fn () => $this->warnAboutGaps()),
            ]);
    }

    private function copyRatesAction(): Action
    {
        $may = fn (): bool => (bool) Auth::user()?->can('update', $this->getOwnerRecord());

        return Action::make('copyRates')->label(__('order_ops.rates.copy'))->color('gray')->visible($may)->modalDescription(__('order_ops.rates.copy_help'))
            ->schema([
                Select::make('from')->label(__('order_ops.rates.copy_from'))->options(fn (): array => $this->activeZones())->required(),
                Select::make('to')->label(__('order_ops.rates.copy_to'))->options(fn (): array => $this->activeZones())->required()->different('from'),
            ])
            ->action(function (array $data) use ($may): void {
                abort_unless($may(), 403);

                try {
                    $copied = app(RateCopy::class)->copy($this->carrierId(), (int) $data['from'], (int) $data['to']);
                } catch (RateTierException $exception) {
                    Notification::make()->danger()->title(__('admin.shipping.errors.'.$exception->reason))->body(__('order_ops.rates.copy_refused'))->send();

                    return;
                }

                Notification::make()->success()->title(__('order_ops.rates.copied', ['count' => $copied]))->send();
                $this->warnAboutGaps();
            });
    }

    private function carrierId(): int
    {
        return (int) $this->getOwnerRecord()->getKey();
    }

    private function warnAboutGaps(): void
    {
        if (app(RateCoverage::class)->hasGaps($this->carrierId())) {
            Notification::make()->warning()->persistent()->title(__('order_ops.rates.gap_title'))->body(implode(' ', app(RateCoverage::class)->sentences($this->carrierId())))->send();
        }
    }

    /**
     * An active carrier must stay priced: the last rate of its active zones cannot be deleted while it is live (activation rule of the plan).
     */
    private function keepActiveCarrierPriced(DeleteAction $action, ShippingRate $record): void
    {
        $carrier = $this->getOwnerRecord();

        if (! $carrier instanceof ShippingCarrier || ! $carrier->is_active || $carrier->code_key === ShippingCarrier::CUSTOM_CODE) {
            return;
        }

        $zones = DB::table('shipping_carrier_zones')->where('carrier_id', $carrier->id)->where('is_active', true)->pluck('zone_id')->all();

        if (! DB::table('shipping_rates')->where('carrier_id', $carrier->id)->where('id', '!=', $record->id)->whereIn('zone_id', $zones)->exists()) {
            Notification::make()->title((string) __('admin.shipping.errors.last_rate'))->danger()->send();
            $action->halt();
        }
    }

    /**
     * @return array<int, string>
     */
    private function activeZones(): array
    {
        $carrier = $this->getOwnerRecord();

        return DB::table('shipping_carrier_zones as cz')->join('zones as z', 'z.id', '=', 'cz.zone_id')->where('cz.carrier_id', $carrier->getKey())->where('cz.is_active', true)
            ->orderBy('z.sort_order')->pluck('z.code_key', 'z.id')->map(static fn (string $code, int $id): string => self::zoneName($id, $code))->all();
    }

    /**
     * The currency always comes from the zone, never from the form (a tampered value cannot price a zone in another currency).
     * A fixed price carries no range.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withCurrency(array $data): array
    {
        $data['currency_code'] = (string) DB::table('zones')->where('id', (int) $data['zone_id'])->value('currency_code');

        if (($data['basis'] ?? null) === 'fixed') {
            $data['range_from_milli'] = null;
            $data['range_to_milli'] = null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function store(CreateAction|EditAction $action, array $data, ?ShippingRate $record): ShippingRate
    {
        $carrier = $this->getOwnerRecord();
        abort_unless($carrier instanceof ShippingCarrier, 404);

        try {
            return app(RateSaver::class)->save($carrier->id, $data, $record);
        } catch (RateTierException $exception) {
            Notification::make()->title((string) __('admin.shipping.errors.'.$exception->reason))->danger()->send();
            $action->halt();

            throw $exception;
        }
    }

    /**
     * The zone's name in the shop's main language; its code while it has none.
     */
    private static function zoneName(int $zoneId, string $code): string
    {
        $names = once(static fn (): array => DB::table('zone_translations')->where('locale', app(Locales::class)->default()->code)->pluck('name', 'zone_id')->all());

        return (string) ($names[$zoneId] ?? self::label($code));
    }

    /**
     * Zone codes are ASCII keys ("tr", "eu"); the shared text helper upper-cases them, never a locale-blind built-in.
     */
    private static function label(string $code): string
    {
        return app(TurkishText::class)->upper($code, 'en');
    }
}
