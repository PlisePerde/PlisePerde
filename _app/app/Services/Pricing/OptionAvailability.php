<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\Option;
use App\Models\OptionRule;
use App\Models\Product;
use App\Services\Production\OptionMaterialCoverage;
use Illuminate\Support\Collection;

/**
 * Which choices the wizard must not offer, from the same `option_rules` the validator enforces (T-2.1.07). Given what is chosen so
 * far, a choice is blocked when taking it would break an `excludes` or `requires` rule or a size limit, and a whole group is hidden
 * while no `visible_when` trigger of it is chosen. The validator still refuses a bad configuration whatever the screen shows.
 */
final readonly class OptionAvailability
{
    public function __construct(private ProductOptionRules $optionRules, private OptionMaterialCoverage $coverage) {}

    /**
     * @param  list<int>  $chosenOptionIds
     * @return array{blocked: array<int, string>, causes: array<int, OptionRule>, hiddenGroups: list<int>, unmapped: list<int>}
     *                                                                                                                          blocked: option id => error code of the rule that blocks it; causes: that rule, so the page
     *                                                                                                                          can say why (SHB-11); unmapped: values that cannot be produced yet and are not offered (URT-03)
     */
    public function for(Product $product, array $chosenOptionIds, ?int $widthMm, ?int $heightMm): array
    {
        $rules = $this->optionRules->for($product);
        $causes = [];

        foreach ($rules as $rule) {
            match ($rule->rule_kind->value) {
                'excludes' => $this->excludes($rule, $chosenOptionIds, $causes),
                'dimension_min', 'dimension_max' => $this->dimension($rule, $widthMm, $heightMm, $causes),
                default => null,
            };
        }

        $this->requires($rules, $chosenOptionIds, $causes);

        return [
            'blocked' => array_map(static fn (OptionRule $rule): string => match ($rule->rule_kind->value) {
                'excludes' => 'option_excluded',
                'requires' => 'option_requires',
                default => $rule->rule_kind->value,
            }, $causes),
            'causes' => $causes,
            'hiddenGroups' => $this->hiddenGroups($rules, $chosenOptionIds),
            'unmapped' => $product->has_stock_tracking ? $this->coverage->unmappedOptions($product->id) : [],
        ];
    }

    /**
     * Either side of an exclusion blocks the other while it is chosen.
     *
     * @param  list<int>  $chosen
     * @param  array<int, OptionRule>  $causes
     */
    private function excludes(OptionRule $rule, array $chosen, array &$causes): void
    {
        if ($rule->then_option_id === null) {
            return;
        }

        if (in_array($rule->if_option_id, $chosen, true)) {
            $causes[$rule->then_option_id] = $rule;
        }

        if (in_array($rule->then_option_id, $chosen, true)) {
            $causes[$rule->if_option_id] = $rule;
        }
    }

    /**
     * A trigger option that the current size would make invalid cannot be picked.
     *
     * @param  array<int, OptionRule>  $causes
     */
    private function dimension(OptionRule $rule, ?int $widthMm, ?int $heightMm, array &$causes): void
    {
        $value = match ($rule->dimension_axis?->value) {
            'width' => $widthMm,
            'height' => $heightMm,
            'area' => $widthMm !== null && $heightMm !== null ? $widthMm * $heightMm : null,
            default => null,
        };

        if ($value === null || $rule->dimension_value_mm === null) {
            return;
        }

        $isMin = $rule->rule_kind->value === 'dimension_min';

        if ($isMin ? $value < $rule->dimension_value_mm : $value > $rule->dimension_value_mm) {
            $causes[$rule->if_option_id] = $rule;
        }
    }

    /**
     * With the trigger chosen, only the listed values of the target group stay open.
     *
     * @param  Collection<int, OptionRule>  $rules
     * @param  list<int>  $chosen
     * @param  array<int, OptionRule>  $causes
     */
    private function requires(Collection $rules, array $chosen, array &$causes): void
    {
        $requires = $rules->filter(static fn (OptionRule $rule): bool => $rule->rule_kind->value === 'requires' && in_array($rule->if_option_id, $chosen, true));

        $grouped = $requires->groupBy('then_option_group_id');
        $optionsByGroup = $grouped->isEmpty() ? collect() : Option::query()->whereIn('option_group_id', $grouped->keys()->map(intval(...))->all())->get(['id', 'option_group_id'])->groupBy('option_group_id');

        foreach ($grouped as $groupId => $group) {
            $allowed = $group->map(static fn (OptionRule $rule): ?int => $rule->then_option_id)->all();

            foreach ($optionsByGroup->get((int) $groupId, collect()) as $option) {
                if (! in_array((int) $option->id, $allowed, true)) {
                    $causes[(int) $option->id] = $group->firstOrFail();
                }
            }
        }
    }

    /**
     * @param  Collection<int, OptionRule>  $rules
     * @param  list<int>  $chosen
     * @return list<int>
     */
    private function hiddenGroups(Collection $rules, array $chosen): array
    {
        $hidden = [];

        foreach ($rules->filter(static fn (OptionRule $rule): bool => $rule->rule_kind->value === 'visible_when')->groupBy('then_option_group_id') as $groupId => $group) {
            if (! $group->contains(static fn (OptionRule $rule): bool => in_array($rule->if_option_id, $chosen, true))) {
                $hidden[] = (int) $groupId;
            }
        }

        return $hidden;
    }
}
