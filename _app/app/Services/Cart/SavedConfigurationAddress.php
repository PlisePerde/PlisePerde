<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\PriceRequest;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\ProductVariant;
use App\Models\Slug;
use App\Services\Catalog\WizardCatalog;
use App\Services\Localization\Locales;
use App\Settings\PricingSettings;

/**
 * Reads the product page address a shopper kept for later (spec: saved sizes) back into a price request: the product from the path,
 * the size, the choices, the variant and the quantity from the query names of that language (config/wizard.php). The address comes
 * from the browser, so it is untrusted: anything unknown is dropped, and the price request still goes through the configuration
 * validator before anything reaches the cart.
 */
final readonly class SavedConfigurationAddress
{
    private const int MAX_LENGTH = 2000;

    public function __construct(private Locales $locales, private PricingSettings $pricing, private WizardCatalog $catalog) {}

    public function request(string $address): ?PriceRequest
    {
        if (strlen($address) > self::MAX_LENGTH || ! str_starts_with($address, '/') || str_starts_with($address, '//') || str_contains($address, '\\')) {
            return null;
        }

        $parts = parse_url($address);
        $path = is_array($parts) ? ($parts['path'] ?? '') : '';

        if (! is_array($parts) || isset($parts['host']) || $path === '') {
            return null;
        }

        $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));
        $locale = $this->locales->default()->code;

        if (count($segments) === 2 && $this->locales->isActive($segments[0])) {
            $locale = $segments[0];
            array_shift($segments);
        }

        if (count($segments) !== 1) {
            return null;
        }

        $productId = Slug::query()->where('locale', $locale)->where('slug', $segments[0])->whereNotNull('product_id')->value('product_id');

        if (! is_numeric($productId)) {
            return null;
        }

        $all = config()->array('wizard.query');
        $names = $all[$locale] ?? $all[$this->locales->default()->code];
        parse_str((string) ($parts['query'] ?? ''), $query);

        [$optionIds, $fabricId] = $this->options($query[$names['choices']] ?? []);

        return new PriceRequest(
            (int) $productId,
            $fabricId !== null ? $this->catalog->variantIdOfFabric((int) $productId, $fabricId) : $this->variantId((int) $productId, $query[$names['variant']] ?? null),
            $this->millimetres($query[$names['width']] ?? null),
            $this->millimetres($query[$names['height']] ?? null),
            $optionIds,
            $this->quantity($query[$names['quantity']] ?? null),
        );
    }

    private function millimetres(mixed $value): ?int
    {
        return is_string($value) && ctype_digit($value) && strlen($value) <= 6 && (int) $value > 0 ? (int) $value : null;
    }

    private function quantity(mixed $value): int
    {
        $quantity = is_string($value) && ctype_digit($value) && strlen($value) <= 4 ? (int) $value : 1;

        return min(max(1, $quantity), $this->pricing->max_quantity);
    }

    private function variantId(int $productId, mixed $key): ?int
    {
        if (! is_string($key) || $key === '') {
            return null;
        }

        $id = ProductVariant::query()->where('product_id', $productId)->where('sku_key', $key)->value('id');

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * @return array{list<int>, int|null} the option ids, and the fabric among them: a fabric names the variant that is sold
     */
    private function options(mixed $choices): array
    {
        if (! is_array($choices)) {
            return [[], null];
        }

        $ids = [];
        $fabricId = null;

        foreach ($choices as $code => $value) {
            if (! is_string($code) || ! is_string($value)) {
                continue;
            }

            $id = Option::query()->where('value_key', $value)->whereHas('group', static fn ($group) => $group->where('code_key', $code))->value('id');

            if (is_numeric($id)) {
                $ids[] = (int) $id;
                $fabricId = $code === OptionGroup::FABRIC_CODE ? (int) $id : $fabricId;
            }
        }

        return [$ids, $fabricId];
    }
}
