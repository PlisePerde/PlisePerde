<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\TaxClasses\TaxClassResource;
use App\Filament\Resources\Zones\ShopVatDisplayAction;
use App\Filament\Resources\Zones\VatRateAction;
use App\Filament\Resources\Zones\ZoneResource;
use App\Services\Pricing\PriceEntryGuard;
use App\Services\Pricing\PriceModePreview;
use App\Services\Regions\VatOverview;
use App\Settings\TaxSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * VAT settings. Switching how catalogue amounts are read (spec 062) is refused while a tax class has no home rate (KK-06), and,
 * because the stored numbers keep their value but change their meaning, it asks to be confirmed once prices exist (S-2).
 */
final class TaxSettingsPage extends GroupSettingsPage
{
    use ShowsMenuTabs;

    private const string SWITCH = 'prices_include_tax';

    #[\Override]
    protected static ?string $slug = 'tax-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    public bool $priceModeConfirmed = false;

    /**
     * The rates and the way each zone shows VAT sit under the settings, so everything about VAT is read in one place.
     */
    #[\Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->settingsForm(),
            Section::make(__('order_ops.vat_rates.title'))->description(__('order_ops.vat_rates.help'))->schema([
                TextEntry::make('vat_rates')->label(__('order_ops.vat_rates.title'))->hiddenLabel()->listWithLineBreaks()->state(static fn (): array => app(VatOverview::class)->rateLines()),
            ]),
            Section::make(__('order_ops.vat_rates.zones_title'))->description(__('order_ops.vat_rates.zones_help'))
                ->headerActions([Action::make('openZoneDisplay')->label(__('order_ops.vat_rates.open_zones'))->color('gray')->visible(static fn (): bool => ZoneResource::canViewAny())->url(static fn (): string => ZoneResource::getUrl('index'))])
                ->schema([TextEntry::make('vat_zones')->label(__('order_ops.vat_rates.zones_title'))->hiddenLabel()->listWithLineBreaks()->state(static fn (): array => app(VatOverview::class)->displayLines())]),
        ]);
    }

    /**
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        return [...parent::getHeaderActions(), ShopVatDisplayAction::make(), VatRateAction::make()];
    }

    protected static function group(): string
    {
        return 'tax';
    }

    #[\Override]
    public function save(): void
    {
        if ($this->switchesPriceMode() && ! $this->priceModeConfirmed && app(PriceEntryGuard::class)->hasStoredPrices()) {
            $this->askFirst('confirmPriceMode');

            return;
        }

        parent::save();
        $this->priceModeConfirmed = false;
    }

    public function confirmPriceModeAction(): Action
    {
        return Action::make('confirmPriceMode')
            ->requiresConfirmation()
            ->modalHeading(__('price_entry.confirm_heading'))
            ->modalDescription(fn (): string => $this->priceModeDescription())
            ->modalSubmitActionLabel(__('price_entry.confirm_action'))
            ->color('warning')
            ->action(function (): void {
                abort_unless(self::canAccess(), 403);
                $this->priceModeConfirmed = true;
                $this->save();
            });
    }

    /**
     * The general warning followed by what a few real products cost the customer before and after (CY-01).
     */
    private function priceModeDescription(): string
    {
        $examples = app(PriceModePreview::class)->examples((bool) data_get($this->data, self::group().'.'.self::SWITCH));

        return implode(' ', [(string) __('price_entry.confirm_description'), ...array_map(static fn (array $example): string => (string) __('order_ops.price_mode.example', $example), $examples)]);
    }

    /**
     * Switching the VAT words off takes them away in several places at once, so those places are named first (CY-02).
     */
    #[\Override]
    protected function separateConfirmation(): ?string
    {
        $typed = data_get($this->data, self::group().'.show_vat_notice');

        return in_array('show_vat_notice', $this->typedChanges(self::group()), true) && ! (bool) $typed
            ? (string) __('settings_flow.vat_notice_off')
            : null;
    }

    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        return in_array(self::SWITCH, $changed, true) && (bool) ($submitted[self::SWITCH] ?? false) ? app(PriceEntryGuard::class)->refusal() : null;
    }

    /**
     * A missing home VAT rate is added on the zone screen, for the tax classes listed on theirs (CY-03).
     */
    #[\Override]
    protected function refusalActions(string $group): array
    {
        return array_values(array_filter([
            ZoneResource::canViewAny() ? Action::make('openZones')->label(ZoneResource::getPluralModelLabel())->url(ZoneResource::getUrl('index')) : null,
            TaxClassResource::canViewAny() ? Action::make('openTaxClasses')->label(TaxClassResource::getPluralModelLabel())->url(TaxClassResource::getUrl('index')) : null,
        ]));
    }

    private function switchesPriceMode(): bool
    {
        $submitted = $this->data[self::group()][self::SWITCH] ?? null;

        return self::canAccess() && $submitted !== null && (bool) $submitted !== app(TaxSettings::class)->prices_include_tax;
    }
}
