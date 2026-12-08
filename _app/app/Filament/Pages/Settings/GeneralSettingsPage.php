<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Services\Pricing\BillableSizeResolver;
use App\Settings\PricingSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Number;

final class GeneralSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'general-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    /** Example sizes (width, height in millimetres) the confirmation of the size rule prices before and after. */
    private const array EXAMPLE_SIZES_MM = [[900, 1000], [870, 1230], [1500, 2010]];

    public bool $sizeRuleConfirmed = false;

    protected static function group(): string
    {
        return 'general';
    }

    /**
     * @return list<string>
     */
    protected static function groups(): array
    {
        return ['general', 'catalog', 'cart', 'checkout', 'pricing', 'orders', 'inventory', 'production', 'purchasing', 'documents', 'returns', 'reviews', 'search', 'retention'];
    }

    #[\Override]
    public function save(): void
    {
        if (! $this->sizeRuleConfirmed && $this->changesSizeRule()) {
            $this->askFirst('confirmSizeRule');

            return;
        }

        parent::save();
        $this->sizeRuleConfirmed = false;
    }

    /**
     * The rounding step and the flat-price area change what every made-to-measure line costs at once (CN-02).
     */
    public function confirmSizeRuleAction(): Action
    {
        return Action::make('confirmSizeRule')
            ->requiresConfirmation()
            ->modalHeading(__('settings_flow.size_rule_heading'))
            ->modalDescription(fn (): string => $this->sizeRuleExamples())
            ->modalSubmitActionLabel(__('settings_flow.size_rule_confirm'))
            ->color('warning')
            ->action(function (): void {
                abort_unless(self::canAccess(), 403);
                $this->sizeRuleConfirmed = true;
                $this->save();
            });
    }

    private function changesSizeRule(): bool
    {
        if (! in_array('pricing', self::editableGroups(), true)) {
            return false;
        }

        [$step, $flat] = $this->typedSizeRule();
        $stored = app(PricingSettings::class);

        return ($step !== null && $step !== $stored->size_step_mm) || ($flat !== null && $flat !== $stored->flat_price_area_mm2);
    }

    /**
     * @return array{0: int|null, 1: int|null} the typed step and flat-price area
     */
    private function typedSizeRule(): array
    {
        $typed = [data_get($this->data, 'pricing.size_step_mm'), data_get($this->data, 'pricing.flat_price_area_mm2')];

        return [is_numeric($typed[0]) ? (int) $typed[0] : null, is_numeric($typed[1]) ? (int) $typed[1] : null];
    }

    private function sizeRuleExamples(): string
    {
        [$step, $flat] = $this->typedSizeRule();
        $stored = app(PricingSettings::class);
        $lines = [(string) __('settings_flow.size_rule_intro')];

        foreach (self::EXAMPLE_SIZES_MM as [$width, $height]) {
            $lines[] = (string) __('settings_flow.size_rule_line', [
                'width' => intdiv($width, 10), 'height' => intdiv($height, 10),
                'old' => $this->squareMetres(BillableSizeResolver::billableArea($width, $height, $stored->size_step_mm, $stored->flat_price_area_mm2)),
                'new' => $this->squareMetres(BillableSizeResolver::billableArea($width, $height, $step ?? $stored->size_step_mm, $flat ?? $stored->flat_price_area_mm2)),
            ]);
        }

        return implode(' ', $lines);
    }

    private function squareMetres(int $areaMm2): string
    {
        return (string) Number::format($areaMm2 / 1_000_000, maxPrecision: 4, locale: app()->getLocale());
    }
}
