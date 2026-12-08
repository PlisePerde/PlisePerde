<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\SizeLimits;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Pricing\BillableSizeResolver;
use App\Services\Pricing\BlockedChoiceReason;
use App\Services\Pricing\EffectiveSizeLimits;
use App\Services\Pricing\ProductOptionRules;
use Livewire\Attributes\Locked;

/**
 * Which field or step of the wizard is wrong right now, said next to it (SHB-06, SHB-11, SHB-27): the size against the limits the
 * choices leave, and every chosen value the rules or its own size limit no longer allow. A value is never changed silently.
 * The component declares `product`, `groups`, `choices`, `widthInput`, `heightInput`, `widthMm`, `heightMm`, `availability()` and
 * `sizeLimits()`.
 */
trait ValidatesWizardSteps
{
    private const int MM2_PER_HUNDREDTH_M2 = 10_000;

    /**
     * Whether each step, in page order, can be left; the phone bar locks "next" on a step that cannot (SHB-06).
     *
     * @var list<bool>
     */
    #[Locked]
    public array $validSteps = [];

    /**
     * @return array{width: string|null, height: string|null}
     */
    public function sizeErrors(): array
    {
        $limits = $this->sizeLimits();

        return [
            'width' => $this->lengthError($this->widthInput, $this->widthMm, $limits, true),
            'height' => $this->lengthError($this->heightInput, $this->heightMm, $limits, false),
        ];
    }

    /**
     * The area limit of the chosen values, which neither length breaks on its own.
     */
    public function areaError(): ?string
    {
        $limits = $this->sizeLimits();

        if ($this->widthMm === null || $this->heightMm === null || $limits->allowsArea($this->widthMm, $this->heightMm)) {
            return null;
        }

        return (string) __('wizard.area_limit', ['area' => $this->squareMetreText((int) $limits->maxAreaMm2)]);
    }

    private function lengthError(string $input, ?int $millimetres, SizeLimits $limits, bool $isWidth): ?string
    {
        if ($millimetres === null) {
            return trim($input) === '' ? null : (string) __('wizard.invalid_number');
        }

        $hardMax = config()->integer('pricing.max_dimension_mm');
        $priced = app(BillableSizeResolver::class)->roundUp($millimetres);
        $fits = $isWidth
            ? $limits->allowsWidth($millimetres, $hardMax) && $limits->allowsWidth($priced, $hardMax)
            : $limits->allowsHeight($millimetres, $hardMax) && $limits->allowsHeight($priced, $hardMax);

        if ($fits) {
            return null;
        }

        $min = $isWidth ? $limits->minWidthMm : $limits->minHeightMm;
        $top = $isWidth ? $limits->widthCeiling($hardMax) : $limits->heightCeiling($hardMax);

        return (string) __('wizard.length_range', ['min' => $this->limitText($min), 'max' => $this->limitText($top), 'unit' => $this->unit()->value]);
    }

    /**
     * Why a chosen value no longer holds, keyed by the group code it is chosen in (KAT-23, KAT-25).
     *
     * @return array<string, string>
     */
    public function groupErrors(): array
    {
        $availability = $this->availability();
        $errors = [];

        foreach ($this->groups as $step) {
            foreach ($step['options'] as $option) {
                if (($this->choices[$step['group']->code_key] ?? null) !== $option->value_key) {
                    continue;
                }

                $error = isset($availability['causes'][$option->id])
                    ? app(BlockedChoiceReason::class)->for($option, $availability['causes'][$option->id], $this->optionNames(), app()->getLocale())
                    : $this->ownLimitError($option);

                if ($error !== null) {
                    $errors[$step['group']->code_key] = $error;
                }
            }
        }

        return $errors;
    }

    /**
     * The size fits the product but not the size window of this one value (for example a motor that needs a wider blind).
     */
    private function ownLimitError(Option $option): ?string
    {
        if ($this->widthMm === null || $this->heightMm === null) {
            return null;
        }

        $calculator = app(EffectiveSizeLimits::class);
        $own = $calculator->for($this->product, [$option->id]);

        if ($this->fitsLimits($own) || ! $this->fitsLimits($calculator->for($this->product, []))) {
            return null;
        }

        $name = $this->optionNames()[$option->id] ?? $option->value_key;

        return __('wizard.value_limits', [
            'option' => $name,
            'min_width' => $this->centimetres($own->minWidthMm), 'max_width' => $this->centimetres($own->maxWidthMm),
            'min_height' => $this->centimetres($own->minHeightMm), 'max_height' => $this->centimetres($own->maxHeightMm),
        ]).($own->maxAreaMm2 === null ? '' : ' '.__('wizard.area_limit', ['area' => $this->squareMetreText($own->maxAreaMm2)]));
    }

    private function fitsLimits(SizeLimits $limits): bool
    {
        $hardMax = config()->integer('pricing.max_dimension_mm');

        return $limits->allowsSize((int) $this->widthMm, (int) $this->heightMm, $hardMax) && $limits->allowsArea((int) $this->widthMm, (int) $this->heightMm);
    }

    private function squareMetreText(int $squareMillimetres): string
    {
        $hundredths = intdiv($squareMillimetres, self::MM2_PER_HUNDREDTH_M2);

        return intdiv($hundredths, 100).$this->decimalSeparator().str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<int, string> option id => the name the page prints
     */
    public function optionNames(): array
    {
        $names = [];

        foreach ($this->groups as $step) {
            foreach ($step['options'] as $option) {
                $names[$option->id] = $option->translatedOrDefault('name', app()->getLocale()) ?? $option->value_key;
            }
        }

        return $names;
    }

    private function isRequiredGroup(OptionGroup $group): bool
    {
        return app(ProductOptionRules::class)->requiredGroups($this->product)->contains('option_group_id', $group->id);
    }

    private function sizeStepIsValid(): bool
    {
        return $this->widthMm !== null && $this->heightMm !== null && array_filter($this->sizeErrors()) === [] && $this->areaError() === null;
    }
}
