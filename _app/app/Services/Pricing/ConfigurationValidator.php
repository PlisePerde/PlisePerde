<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\ConfigurationError;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\ConfigurationErrorCode;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Option;
use App\Models\OptionRule;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Services\Cart\FabricSamples;
use App\Services\Catalog\DimensionParser;
use App\Settings\PricingSettings;
use Illuminate\Support\Collection;
use NumberFormatter;

/**
 * Turns untrusted input into a ValidConfiguration or a list of coded errors (catalog.md §3.2, KAT-23):
 * size limits, assigned and active values, visibility, requires/excludes and dimension rules, quantity.
 */
final readonly class ConfigurationValidator
{
    private const int MM2_PER_HUNDREDTH_M2 = 10_000;

    public function __construct(private PricingSettings $settings, private FabricSamples $samples, private EffectiveSizeLimits $limits, private BillableSizeResolver $sizes, private DimensionParser $dimensions, private ProductOptionRules $optionRules, private PricingReads $reads) {}

    /**
     * @throws InvalidConfigurationException
     */
    public function validate(PriceRequest $request): ValidConfiguration
    {
        $product = $this->reads->product($request->productId);

        if (! $product instanceof Product || $product->status !== PublicationStatus::Published) {
            throw new InvalidConfigurationException([new ConfigurationError(ConfigurationErrorCode::ProductUnavailable)]);
        }

        if ($product->type === ProductType::FabricSample && ! $this->samples->enabled()) {
            throw new InvalidConfigurationException([new ConfigurationError(ConfigurationErrorCode::ProductUnavailable)]);
        }

        return $this->evaluate($product, $request);
    }

    /**
     * Every rule except "is the product on sale": the publication check runs it on a product that is not published yet.
     *
     * @throws InvalidConfigurationException
     */
    public function evaluate(Product $product, PriceRequest $request): ValidConfiguration
    {
        $errors = [];
        $variant = $this->variant($product, $request->variantId, $errors);
        $options = $this->chosenOptions($product, $request->optionIds, $errors);

        if ($product->type->requiresDimensions()) {
            $this->checkSize($product, $request, $options, $errors);
        }

        $options = $this->applyRules($product, $request, $options, $errors);
        $this->checkQuantity($product->type === ProductType::FabricSample ? 1 : $this->settings->max_quantity, $request->quantity, $errors);

        if ($errors !== [] || ! $variant instanceof ProductVariant) {
            throw new InvalidConfigurationException($errors === [] ? [new ConfigurationError(ConfigurationErrorCode::VariantInvalid)] : $errors);
        }

        return new ValidConfiguration($product, $variant, $request->widthMm, $request->heightMm, array_values($options->all()), $request->quantity);
    }

    /**
     * @param  list<ConfigurationError>  $errors
     */
    private function variant(Product $product, ?int $variantId, array &$errors): ?ProductVariant
    {
        $variant = $this->reads->activeVariant($product->id, $variantId);

        if (! $variant instanceof ProductVariant) {
            $errors[] = new ConfigurationError(ConfigurationErrorCode::VariantInvalid);
        }

        return $variant;
    }

    /**
     * @param  list<int>  $optionIds
     * @param  list<ConfigurationError>  $errors
     * @return Collection<int, Option>
     */
    private function chosenOptions(Product $product, array $optionIds, array &$errors): Collection
    {
        $allowed = $product->type === ProductType::FabricSample
            ? $this->sampleFabricIds($product, $optionIds, $errors)
            : $this->reads->productOptions($product->id)->filter(static fn (ProductOption $link): bool => $link->is_active)->map(static fn (ProductOption $link): int => $link->option_id)->values()->all();
        $off = $this->optionRules->inactiveGroupIds();
        $options = $this->reads->activeOptions($product->id, $optionIds)->reject(static fn (Option $option): bool => in_array($option->option_group_id, $off, true));

        foreach ($optionIds as $id) {
            if (! in_array($id, $allowed, true) || ! $options->contains('id', $id)) {
                $errors[] = new ConfigurationError(ConfigurationErrorCode::OptionNotAllowed, ['option' => $id]);
            }
        }

        return $options->filter(static fn (Option $option): bool => in_array($option->id, $allowed, true))->values();
    }

    /**
     * The choices of a sample set are its fabrics (spec 100 §8): only the fabrics of its active variants, each once.
     *
     * @param  list<int>  $optionIds
     * @param  list<ConfigurationError>  $errors
     * @return list<int>
     */
    private function sampleFabricIds(Product $product, array $optionIds, array &$errors): array
    {
        foreach (array_diff_assoc($optionIds, array_unique($optionIds)) as $twice) {
            $errors[] = new ConfigurationError(ConfigurationErrorCode::OptionNotAllowed, ['option' => $twice]);
        }

        return array_values(array_map(intval(...), ProductVariant::query()->where('product_id', $product->id)->where('status', VariantStatus::Active->value)
            ->whereNotNull('fabric_option_id')->pluck('fabric_option_id')->all()));
    }

    /**
     * @param  Collection<int, Option>  $options
     * @param  list<ConfigurationError>  $errors
     */
    private function checkSize(Product $product, PriceRequest $request, Collection $options, array &$errors): void
    {
        if ($request->widthMm === null || $request->heightMm === null) {
            $errors[] = new ConfigurationError(ConfigurationErrorCode::SizeRequired);

            return;
        }

        $limits = $this->limits->for($product, $options->map(static fn (Option $option): int => $option->id)->values()->all());
        $hardMax = config()->integer('pricing.max_dimension_mm');

        $pricedWidth = $this->sizes->roundUp($request->widthMm);
        $pricedHeight = $this->sizes->roundUp($request->heightMm);

        if (! $limits->allowsSize($request->widthMm, $request->heightMm, $hardMax) || ! $limits->allowsSize($pricedWidth, $pricedHeight, $hardMax)) {
            $errors[] = new ConfigurationError(ConfigurationErrorCode::SizeOutOfRange, ['min_width' => (int) $limits->minWidthMm, 'max_width' => (int) $limits->maxWidthMm, 'min_height' => (int) $limits->minHeightMm, 'max_height' => (int) $limits->maxHeightMm]);
        } elseif (! $limits->allowsArea($request->widthMm, $request->heightMm)) {
            $errors[] = new ConfigurationError(ConfigurationErrorCode::AreaTooLarge, ['max_area' => (int) $limits->maxAreaMm2]);
        }
    }

    /**
     * @param  Collection<int, Option>  $options
     * @param  list<ConfigurationError>  $errors
     * @return Collection<int, Option>
     */
    private function applyRules(Product $product, PriceRequest $request, Collection $options, array &$errors): Collection
    {
        $rules = $this->optionRules->for($product);

        $options = $this->applyVisibility($rules, $options);
        $chosen = $options->map(static fn (Option $option): int => $option->id)->all();

        foreach ($rules->where('rule_kind.value', 'requires')->groupBy(static fn (OptionRule $rule): string => $rule->if_option_id.':'.$rule->then_option_group_id) as $group) {
            $first = $group->first();

            if (! $first instanceof OptionRule || ! in_array($first->if_option_id, $chosen, true)) {
                continue;
            }

            $allowed = $group->map(static fn (OptionRule $rule): ?int => $rule->then_option_id)->all();
            $current = $options->first(static fn (Option $option): bool => $option->option_group_id === $first->then_option_group_id);

            if ($current instanceof Option && ! in_array($current->id, $allowed, true)) {
                $errors[] = new ConfigurationError(ConfigurationErrorCode::OptionRequires, ['option' => $current->id]);
            }
        }

        foreach ($rules->where('rule_kind.value', 'excludes') as $rule) {
            if (in_array($rule->if_option_id, $chosen, true) && in_array($rule->then_option_id, $chosen, true)) {
                $errors[] = new ConfigurationError(ConfigurationErrorCode::OptionExcluded, ['option' => (int) $rule->then_option_id]);
            }
        }

        foreach ($rules->filter(static fn (OptionRule $rule): bool => in_array($rule->rule_kind->value, ['dimension_min', 'dimension_max'], true)) as $rule) {
            if (in_array($rule->if_option_id, $chosen, true)) {
                $this->checkDimensionRule($rule, $request, $errors);
            }
        }

        $this->checkRequiredGroups($product, $options, $rules, $errors);

        return $options;
    }

    /**
     * Groups targeted by visible_when rules are hidden unless a rule's trigger value is chosen; hidden choices are dropped.
     *
     * @param  Collection<int, OptionRule>  $rules
     * @param  Collection<int, Option>  $options
     * @return Collection<int, Option>
     */
    private function applyVisibility(Collection $rules, Collection $options): Collection
    {
        $visibleRules = $rules->filter(static fn (OptionRule $rule): bool => $rule->rule_kind->value === 'visible_when');
        $chosen = $options->map(static fn (Option $option): int => $option->id)->all();
        $hidden = [];

        foreach ($visibleRules->groupBy('then_option_group_id') as $groupId => $groupRules) {
            $visible = $groupRules->contains(static fn (OptionRule $rule): bool => in_array($rule->if_option_id, $chosen, true));

            if (! $visible) {
                $hidden[] = (int) $groupId;
            }
        }

        return $options->reject(static fn (Option $option): bool => in_array($option->option_group_id, $hidden, true))->values();
    }

    /**
     * @param  list<ConfigurationError>  $errors
     */
    private function checkDimensionRule(OptionRule $rule, PriceRequest $request, array &$errors): void
    {
        $value = match ($rule->dimension_axis?->value) {
            'width' => $request->widthMm,
            'height' => $request->heightMm,
            'area' => $request->widthMm !== null && $request->heightMm !== null ? $request->widthMm * $request->heightMm : null,
            default => null,
        };

        if ($value === null || $rule->dimension_value_mm === null) {
            return;
        }

        $isMin = $rule->rule_kind->value === 'dimension_min';

        if ($isMin ? $value < $rule->dimension_value_mm : $value > $rule->dimension_value_mm) {
            $errors[] = new ConfigurationError($isMin ? ConfigurationErrorCode::DimensionMin : ConfigurationErrorCode::DimensionMax, $this->limitParameters($rule->dimension_axis->value, $rule->dimension_value_mm));
        }
    }

    /**
     * The limit in the unit the customer types or reads (cm for width and height, m² for the area), not in stored millimetres.
     *
     * @return array{value: string, unit: string}
     */
    private function limitParameters(string $axis, int $limitMm): array
    {
        $separator = (string) new NumberFormatter(app()->getLocale(), NumberFormatter::DECIMAL)->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);

        if ($axis === 'area') {
            $hundredths = intdiv($limitMm, self::MM2_PER_HUNDREDTH_M2);
            $text = intdiv($hundredths, 100).($hundredths % 100 === 0 ? '' : $separator.rtrim(str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT), '0'));

            return ['value' => $text, 'unit' => 'm²'];
        }

        return ['value' => $this->dimensions->toCentimetreText($limitMm, $separator), 'unit' => 'cm'];
    }

    /**
     * @param  Collection<int, Option>  $options
     * @param  Collection<int, OptionRule>  $rules
     * @param  list<ConfigurationError>  $errors
     */
    private function checkRequiredGroups(Product $product, Collection $options, Collection $rules, array &$errors): void
    {
        $chosen = $options->map(static fn (Option $option): int => $option->id)->all();
        $conditional = $rules->filter(static fn (OptionRule $rule): bool => $rule->rule_kind->value === 'visible_when')->map(static fn (OptionRule $rule): ?int => $rule->then_option_group_id)->unique()->all();

        foreach ($this->optionRules->requiredGroups($product) as $link) {
            $isConditional = in_array($link->option_group_id, $conditional, true);
            $visibleTriggers = $rules->filter(static fn (OptionRule $rule): bool => $rule->rule_kind->value === 'visible_when' && $rule->then_option_group_id === $link->option_group_id && in_array($rule->if_option_id, $chosen, true));

            if ($isConditional && $visibleTriggers->isEmpty()) {
                continue;
            }

            if (! $options->contains(static fn (Option $option): bool => $option->option_group_id === $link->option_group_id)) {
                $errors[] = new ConfigurationError(ConfigurationErrorCode::OptionMissing, ['group' => $link->option_group_id]);
            }
        }
    }

    /**
     * @param  list<ConfigurationError>  $errors
     */
    private function checkQuantity(int $max, int $quantity, array &$errors): void
    {
        if ($quantity < 1 || $quantity > $max) {
            $errors[] = new ConfigurationError(ConfigurationErrorCode::QuantityOutOfRange, ['max' => $max]);
        }
    }
}
