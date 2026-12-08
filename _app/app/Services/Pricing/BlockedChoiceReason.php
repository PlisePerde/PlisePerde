<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\Option;
use App\Models\OptionRule;
use App\Services\Catalog\DimensionParser;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ScaledDecimal;
use App\ValueObjects\Dimensions;

/**
 * Why a value cannot be chosen, in words that tell the visitor what to change (SHB-11): the other value of an exclusion, the
 * choice that narrows a group, or the smallest or largest size the value is made in.
 */
final readonly class BlockedChoiceReason
{
    public function __construct(private DimensionParser $dimensions, private MoneyFormatter $formatter) {}

    /**
     * @param  array<int, string>  $names  option id => the name the page prints
     */
    public function for(Option $blocked, OptionRule $rule, array $names, string $locale): string
    {
        $name = static fn (?int $id): string => $id === null ? '' : ($names[$id] ?? (string) Option::query()->find($id)?->translated('name', $locale));

        return match ($rule->rule_kind->value) {
            'excludes' => (string) __('wizard.reason.excludes', ['other' => $name($rule->if_option_id === $blocked->id ? $rule->then_option_id : $rule->if_option_id)]),
            'requires' => (string) __('wizard.reason.requires', ['other' => $name($rule->if_option_id)]),
            default => $this->dimensionReason($rule, $name($blocked->id), $locale),
        };
    }

    private function dimensionReason(OptionRule $rule, string $name, string $locale): string
    {
        $axis = (string) $rule->dimension_axis?->value;
        $limit = (int) $rule->dimension_value_mm;
        $separator = $this->formatter->decimalSeparator($locale);
        $value = $axis === 'area'
            ? ScaledDecimal::format(ScaledDecimal::ratio($limit, Dimensions::MM2_PER_M2, 2), 2, $separator).' m²'
            : $this->dimensions->toCentimetreText($limit, $separator).' cm';

        return (string) __('wizard.reason.'.$rule->rule_kind->value.'.'.$axis, ['option' => $name, 'value' => $value]);
    }
}
