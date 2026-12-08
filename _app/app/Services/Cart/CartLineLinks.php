<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Enums\ProductType;
use App\Models\CartItem;
use App\Models\Option;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;

/**
 * The product page address that carries a cart line's choices (SHB-21: millimetres and value keys, never amounts or ids), used to
 * fix a line that no longer holds and to edit a line (SHB-30). The edit address names the line by its configuration hash.
 */
final readonly class CartLineLinks
{
    public function __construct(private ContentUrl $urls, private Locales $locales) {}

    public function configuration(CartItem $item, string $locale): ?string
    {
        return $this->url($item, $locale, []);
    }

    /**
     * The same choices without the size, for the next window of the same curtain (S-04).
     */
    public function copy(CartItem $item, Product $product, string $locale): ?string
    {
        return $product->type !== ProductType::MadeToMeasure || $item->parent_line_hash !== null
            ? null
            : $this->url($item, $locale, [], withSize: false);
    }

    /**
     * Only a made-to-measure line has a configuration to edit; services follow their parent line.
     */
    public function edit(CartItem $item, Product $product, string $locale): ?string
    {
        return $product->type !== ProductType::MadeToMeasure || $item->parent_line_hash !== null
            ? null
            : $this->url($item, $locale, [$this->names($locale)['edit'] => $item->configuration_hash]);
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function url(CartItem $item, string $locale, array $extra, bool $withSize = true): ?string
    {
        $slug = Slug::query()->where('product_id', $item->product_id)->where('locale', $locale)->value('slug');

        if (! is_string($slug)) {
            return null;
        }

        $names = $this->names($locale);
        $query = [];

        if ($withSize && $item->width_mm !== null && $item->height_mm !== null) {
            $query[$names['width']] = $item->width_mm;
            $query[$names['height']] = $item->height_mm;
        }

        $choices = [];

        foreach (Option::query()->with('group')->whereIn('id', array_map(intval(...), $item->configuration['options'] ?? []))->get() as $option) {
            if ($option->group !== null) {
                $choices[$option->group->code_key] = $option->value_key;
            }
        }

        if ($choices !== []) {
            $query[$names['choices']] = $choices;
        }

        $query[$names['quantity']] = $item->quantity;

        return $this->urls->path($slug, $locale).'?'.http_build_query($query + $extra);
    }

    /**
     * @return array<string, string>
     */
    private function names(string $locale): array
    {
        $all = config()->array('wizard.query');

        return $all[$locale] ?? $all[$this->locales->default()->code];
    }
}
