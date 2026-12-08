<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductOption;
use App\Services\Catalog\Publication\DefaultConfiguration;
use App\Services\Localization\Locales;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\OptionAvailability;
use App\Services\Pricing\ProductOptionRules;

/**
 * What the rules of a product make impossible (KAT-24): a default configuration that no longer passes, and a required group left
 * with no value once some other value is chosen. The caller compares the answer before and after a rule write.
 */
final readonly class OptionRuleConsistency
{
    public function __construct(
        private DefaultConfiguration $defaults,
        private ConfigurationValidator $validator,
        private OptionAvailability $availability,
        private ProductOptionRules $rules,
        private Locales $locales,
    ) {}

    /**
     * @return array<string, string> stable problem key => message naming the locked combination, in the panel language
     */
    public function problems(Product $product): array
    {
        return $this->brokenDefaults($product) + $this->lockedGroups($product);
    }

    /**
     * @return array<string, string>
     */
    private function brokenDefaults(Product $product): array
    {
        $locale = $this->locales->default()->code;
        $problems = [];

        foreach ($this->defaults->requests($product) as $request) {
            try {
                $this->validator->evaluate($product, $request);
            } catch (InvalidConfigurationException $exception) {
                foreach ($exception->errors as $error) {
                    $values = array_map(fn (int $id): string => $this->optionName($id, $locale), $request->optionIds);
                    $problems['default:'.$request->variantId.':'.$error->code->value.':'.json_encode($error->parameters)] = (string) __('option_rule_checks.broken_default', [
                        'combination' => implode(' + ', $values),
                        'reason' => (string) trans('store.configuration.'.$error->code->value, $error->parameters, $locale),
                    ]);
                }
            }
        }

        return $problems;
    }

    /**
     * @return array<string, string>
     */
    private function lockedGroups(Product $product): array
    {
        $locale = $this->locales->default()->code;
        $active = ProductOption::query()->where('product_id', $product->id)->where('is_active', true)->get(['option_group_id', 'option_id']);
        $options = Option::query()->whereIn('id', $active->pluck('option_id')->all())->where('is_active', true)->get(['id', 'option_group_id']);
        $triggers = $this->rules->for($product)->pluck('if_option_id')->unique()->all();
        $required = $this->defaults->groups($product)->where('is_required', true);
        $problems = [];

        foreach ($triggers as $trigger) {
            $own = $options->firstWhere('id', $trigger);

            if (! $own instanceof Option) {
                continue;
            }

            $state = $this->availability->for($product, [(int) $trigger], null, null);

            foreach ($required as $link) {
                if ($link->option_group_id === $own->option_group_id || in_array($link->option_group_id, $state['hiddenGroups'], true)) {
                    continue;
                }

                $usable = $options->where('option_group_id', $link->option_group_id);

                if ($usable->isNotEmpty() && $usable->every(static fn (Option $option): bool => isset($state['blocked'][$option->id]))) {
                    $problems['locked:'.$trigger.':'.$link->option_group_id] = (string) __('option_rule_checks.locked_group', [
                        'trigger' => $this->optionName((int) $trigger, $locale),
                        'group' => (string) ($link->group?->translated('name', $locale) ?? $link->group?->code_key),
                    ]);
                }
            }
        }

        return $problems;
    }

    private function optionName(int $id, string $locale): string
    {
        $option = Option::query()->with('translations')->find($id);

        return (string) ($option?->translated('name', $locale) ?? $option->value_key ?? '#'.$id);
    }
}
