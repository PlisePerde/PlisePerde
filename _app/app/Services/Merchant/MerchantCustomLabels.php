<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Settings\SeoSettings;

/**
 * Values of `custom_label_0`…`custom_label_4` (merchant-center.md §2). What each label means is set in the panel as a rule in
 * `seo.merchant_custom_labels`: `{"index": 0, "rule": "price_band", "options": {...}}`. A rule that is malformed, repeated for an
 * index or unknown is ignored, so a typing slip in the settings never breaks the feed.
 *
 * Rules: `category` (name of the primary category), `price_band` (`options.bands`: list of `{max_minor, label}`, the first band the
 * net starting price fits in; a band without `max_minor` takes the rest), `on_sale` (`options.on`, `options.off`),
 * `product_type` (the product type), `stock` (`options.in`, `options.out`) and `fixed` (`options.value`).
 */
final readonly class MerchantCustomLabels
{
    public const string RULE_CATEGORY = 'category';

    public const string RULE_PRICE_BAND = 'price_band';

    public const string RULE_ON_SALE = 'on_sale';

    public const string RULE_PRODUCT_TYPE = 'product_type';

    public const string RULE_STOCK = 'stock';

    public const string RULE_FIXED = 'fixed';

    public function __construct(private SeoSettings $seo) {}

    /**
     * @param  array{category: string, net_minor: int, on_sale: bool, product_type: string, in_stock: bool}  $facts
     * @return array<string, string> column => value, one entry per label column (empty text when no rule applies)
     */
    public function values(array $facts): array
    {
        $values = [];
        $count = max(0, config()->integer('merchant.custom_label_count'));

        for ($index = 0; $index < $count; $index++) {
            $values['custom_label_'.$index] = '';
        }

        foreach ($this->seo->merchant_custom_labels as $rule) {
            $index = is_array($rule) ? ($rule['index'] ?? null) : null;

            if (! is_int($index) || ! array_key_exists('custom_label_'.$index, $values) || $values['custom_label_'.$index] !== '') {
                continue;
            }

            $options = is_array($rule['options'] ?? null) ? $rule['options'] : [];
            $values['custom_label_'.$index] = $this->apply($rule['rule'] ?? null, $options, $facts);
        }

        return $values;
    }

    /**
     * @param  array<array-key, mixed>  $options
     * @param  array{category: string, net_minor: int, on_sale: bool, product_type: string, in_stock: bool}  $facts
     */
    private function apply(mixed $rule, array $options, array $facts): string
    {
        return match ($rule) {
            self::RULE_CATEGORY => $facts['category'],
            self::RULE_PRICE_BAND => $this->band($options['bands'] ?? null, $facts['net_minor']),
            self::RULE_ON_SALE => $this->text($options[$facts['on_sale'] ? 'on' : 'off'] ?? null),
            self::RULE_PRODUCT_TYPE => $facts['product_type'],
            self::RULE_STOCK => $this->text($options[$facts['in_stock'] ? 'in' : 'out'] ?? null),
            self::RULE_FIXED => $this->text($options['value'] ?? null),
            default => '',
        };
    }

    private function band(mixed $bands, int $netMinor): string
    {
        if (! is_array($bands)) {
            return '';
        }

        $ordered = array_values(array_filter($bands, static fn (mixed $band): bool => is_array($band) && is_string($band['label'] ?? null)));
        usort($ordered, static fn (array $left, array $right): int => ($left['max_minor'] ?? PHP_INT_MAX) <=> ($right['max_minor'] ?? PHP_INT_MAX));

        foreach ($ordered as $band) {
            $max = $band['max_minor'] ?? null;

            if ($max === null || (is_int($max) && $netMinor <= $max)) {
                return $this->text($band['label']);
            }
        }

        return '';
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }
}
