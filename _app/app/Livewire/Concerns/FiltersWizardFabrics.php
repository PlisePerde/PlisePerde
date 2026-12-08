<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\ColourFamily;
use App\Enums\LightTransmission;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Localization\TurkishText;
use Livewire\Attributes\Computed;

/**
 * The fabric step: a light-class filter (SHB-09, KAT-16), a colour family filter and a search by name (W-07). They only
 * narrow the list. The component declares `lightFilter`, `choices` and `groups`.
 */
trait FiltersWizardFabrics
{
    /** A list shorter than this is read faster than it is searched. */
    private const int SEARCHABLE_FROM = 8;

    public string $colourFilter = '';

    public string $fabricQuery = '';

    public function filterLight(string $class): void
    {
        $this->lightFilter = LightTransmission::tryFrom($class)->value ?? '';
    }

    public function filterColour(string $family): void
    {
        $this->colourFilter = ColourFamily::tryFrom($family)->value ?? '';
    }

    /**
     * The values a step shows: fabrics narrowed by light class, colour family and name; the chosen fabric always stays
     * visible, so a filter never hides or replaces a choice (KAT-25).
     *
     * @param  array{group: OptionGroup, options: list<Option>}  $step
     * @return list<Option>
     */
    public function shownOptions(array $step): array
    {
        $query = mb_substr(trim($this->fabricQuery), 0, 60);

        if ($step['group']->code_key !== OptionGroup::FABRIC_CODE || ($this->lightFilter === '' && $this->colourFilter === '' && $query === '')) {
            return $step['options'];
        }

        $chosen = $this->choices[OptionGroup::FABRIC_CODE] ?? null;
        $locale = app()->getLocale();
        $text = app(TurkishText::class);
        $wanted = $query === '' ? '' : $text->fold($query, $locale);

        return array_values(array_filter($step['options'], fn (Option $option): bool => $option->value_key === $chosen || (
            ($this->lightFilter === '' || $option->light_transmission_key?->value === $this->lightFilter)
            && ($this->colourFilter === '' || $option->colour_family_key?->value === $this->colourFilter)
            && ($wanted === '' || str_contains($text->fold((string) ($option->translatedOrDefault('name', $locale) ?? $option->value_key), $locale), $wanted))
        )));
    }

    /**
     * @param  array{group: OptionGroup, options: list<Option>}  $step
     */
    public function fabricSearchOffered(array $step): bool
    {
        return $step['group']->code_key === OptionGroup::FABRIC_CODE && count($step['options']) >= self::SEARCHABLE_FROM;
    }

    /**
     * The colour families the fabrics of a step actually have; one family alone is no filter.
     *
     * @param  array{group: OptionGroup, options: list<Option>}  $step
     * @return list<ColourFamily>
     */
    public function colourFamilies(array $step): array
    {
        if ($step['group']->code_key !== OptionGroup::FABRIC_CODE) {
            return [];
        }

        $present = array_filter(array_map(static fn (Option $option): ?string => $option->colour_family_key?->value, $step['options']));
        $families = array_values(array_filter(ColourFamily::cases(), static fn (ColourFamily $family): bool => in_array($family->value, $present, true)));

        return count($families) > 1 ? $families : [];
    }

    /**
     * The light classes the product's fabrics really have; the filter is offered only when there is something to filter.
     *
     * @return list<LightTransmission>
     */
    #[Computed]
    public function lightClasses(): array
    {
        $classes = [];

        foreach ($this->groups as $step) {
            if ($step['group']->code_key === OptionGroup::FABRIC_CODE) {
                foreach ($step['options'] as $option) {
                    if ($option->light_transmission_key !== null) {
                        $classes[$option->light_transmission_key->value] = $option->light_transmission_key;
                    }
                }
            }
        }

        return count($classes) > 1 ? array_values(array_filter(LightTransmission::cases(), static fn (LightTransmission $case): bool => isset($classes[$case->value]))) : [];
    }
}
