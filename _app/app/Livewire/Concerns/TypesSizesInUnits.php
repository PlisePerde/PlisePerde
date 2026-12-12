<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\LengthUnit;
use App\Services\Catalog\DimensionParser;
use App\Services\Localization\MoneyFormatter;
use App\Settings\CatalogSettings;

/**
 * The unit the visitor types sizes in (W-09). Only the units the shop offers count, whatever a request says; the stored
 * size stays millimetres, and switching the unit rewrites the two boxes from it.
 */
trait TypesSizesInUnits
{
    public string $sizeUnit = 'cm';

    /**
     * @return list<LengthUnit> centimetres first, then the other units the shop switched on
     */
    public function sizeUnits(): array
    {
        $offered = app(CatalogSettings::class)->size_units;

        return array_values(array_filter(LengthUnit::cases(), static fn (LengthUnit $unit): bool => $unit === LengthUnit::Centimetre || in_array($unit->value, $offered, true)));
    }

    public function unit(): LengthUnit
    {
        return $this->offeredUnit($this->sizeUnit);
    }

    private function offeredUnit(string $value): LengthUnit
    {
        $unit = LengthUnit::tryFrom($value);

        return $unit !== null && in_array($unit, $this->sizeUnits(), true) ? $unit : LengthUnit::Centimetre;
    }

    /** How many decimals the size boxes take in the unit now shown. */
    public function typedDecimals(): int
    {
        return $this->unit()->inputDecimals(app(CatalogSettings::class)->dimension_input_decimals);
    }

    /** The decimal mark the size boxes use, the one of the page language. */
    public function typedDecimalMark(): string
    {
        return app(MoneyFormatter::class)->decimalSeparator(app()->getLocale());
    }

    public function useSizeUnit(string $unit): void
    {
        $this->sizeUnit = $this->offeredUnit($unit)->value;
        $this->widthInput = $this->widthMm === null ? '' : $this->lengthText($this->widthMm);
        $this->heightInput = $this->heightMm === null ? '' : $this->lengthText($this->heightMm);
    }

    public function parseLength(string $typed): ?int
    {
        return $this->unit()->toMillimetres($typed, app(DimensionParser::class));
    }

    public function lengthText(int $millimetres): string
    {
        return $this->unit()->text($millimetres, app(DimensionParser::class), $this->decimalSeparator());
    }

    public function limitText(?int $millimetres): string
    {
        return $this->unit()->limitText($millimetres, app(DimensionParser::class), $this->decimalSeparator());
    }
}
