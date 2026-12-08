<?php

declare(strict_types=1);

namespace App\Services\Catalog\Publication;

use App\Data\Catalog\PublicationCandidate;
use App\Data\Catalog\PublicationFailure;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\ConfigurationErrorCode;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Production\RecipeException;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductOption;
use App\Services\Localization\Locales;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Production\RecipeResolver;

/**
 * Conditions 3, 4 and 6: every group has a usable default, the default configuration passes every rule, and a stock-tracked
 * product has a recipe that resolves for each variant (catalog.md §2.2, production.md URT-01…URT-03).
 */
final readonly class ConfigurationConditions
{
    public function __construct(private DefaultConfiguration $defaults, private ConfigurationValidator $validator, private RecipeResolver $recipes, private Locales $locales) {}

    /**
     * @return list<PublicationFailure>
     */
    public function failures(PublicationCandidate $candidate): array
    {
        $product = $candidate->product;
        $groupFailures = $this->groupFailures($product);
        $sizeFailure = $this->sizeFailure($product);

        if ($sizeFailure instanceof PublicationFailure) {
            return [...$groupFailures, $sizeFailure];
        }

        if (! $product->exists) {
            return $groupFailures;
        }

        $configurations = [];

        foreach ($this->defaults->requests($product) as $request) {
            try {
                $configurations[] = $this->validator->evaluate($product, $request);
            } catch (InvalidConfigurationException $exception) {
                // A missing value of a group is already reported by condition 3.
                $broken = array_values(array_filter($exception->errors, static fn ($error): bool => $error->code !== ConfigurationErrorCode::OptionMissing));

                if ($broken !== []) {
                    return [...$groupFailures, new PublicationFailure(4, 'default_breaks_rule', ['rule' => (string) trans('store.configuration.'.$broken[0]->code->value, $broken[0]->parameters, $this->locales->default()->code)])];
                }
            }
        }

        return [...$groupFailures, ...$this->recipeFailures($product, $configurations)];
    }

    /**
     * A made-to-measure product needs a default in every group (KAT-30); other types only in the required ones.
     *
     * @return list<PublicationFailure>
     */
    private function groupFailures(Product $product): array
    {
        if (! $product->exists) {
            return [];
        }

        $usable = ProductOption::query()->where('product_id', $product->id)->where('is_active', true)->whereIn('option_id', Option::query()->where('is_active', true)->select('id'))->get(['option_group_id', 'option_id']);
        $failures = [];

        foreach ($this->defaults->groups($product) as $link) {
            if (! $link->is_required && ! $product->type->requiresDimensions()) {
                continue;
            }

            $name = (string) ($link->group?->translated('name', $this->locales->default()->code) ?? $link->group?->code_key);
            $values = $usable->where('option_group_id', $link->option_group_id)->pluck('option_id')->all();

            if ($values === []) {
                $failures[] = new PublicationFailure(3, 'group_without_value', ['group' => $name]);
            } elseif (! in_array($link->default_option_id, $values, true)) {
                $failures[] = new PublicationFailure(3, 'group_without_default', ['group' => $name]);
            }
        }

        return $failures;
    }

    private function sizeFailure(Product $product): ?PublicationFailure
    {
        if (! $product->type->requiresDimensions()) {
            return null;
        }

        $sizes = array_map($product->measure(...), ['min_width_mm', 'default_width_mm', 'max_width_mm', 'min_height_mm', 'default_height_mm', 'max_height_mm']);

        if (in_array(null, $sizes, true)) {
            return new PublicationFailure(4, 'sizes_missing');
        }

        [$minWidth, $width, $maxWidth, $minHeight, $height, $maxHeight] = $sizes;

        return $width < $minWidth || $width > $maxWidth || $height < $minHeight || $height > $maxHeight
            ? new PublicationFailure(4, 'default_outside_limits')
            : null;
    }

    /**
     * @param  list<ValidConfiguration>  $configurations
     * @return list<PublicationFailure>
     */
    private function recipeFailures(Product $product, array $configurations): array
    {
        if (! $product->has_stock_tracking) {
            return [];
        }

        if ($configurations === []) {
            return [new PublicationFailure(6, 'recipe_unchecked')];
        }

        foreach ($configurations as $configuration) {
            try {
                $this->recipes->resolve($configuration);
            } catch (RecipeException) {
                return [new PublicationFailure(6, 'recipe_unresolved', ['variant' => $configuration->variant->sku_key])];
            }
        }

        return [];
    }
}
