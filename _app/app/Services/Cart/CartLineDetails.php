<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Media\ResponsiveImage;
use App\Enums\ProductType;
use App\Models\CartItem;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Services\Localization\Locales;
use App\Services\Media\ResponsiveImages;
use App\Services\Store\ProductCardMedia;
use Illuminate\Database\Eloquent\Collection;

/**
 * What a cart line looks like to the customer: a small picture and every choice as "Group: Value", so two lines of the same
 * size can be told apart (S-01, S-02). One read of the options serves all lines.
 */
final readonly class CartLineDetails
{
    public function __construct(private ProductCardMedia $productPictures, private ResponsiveImages $images, private Locales $locales) {}

    /**
     * The picture is the photo of the chosen fabric, else the product photo; without any photo the fabric colour stands in.
     *
     * @param  Collection<int, CartItem>  $items
     * @param  Collection<int, Product>  $products  keyed by id, with their texts
     * @return array<int, array{picture: ResponsiveImage|null, colour: string|null, choices: list<string>}> cart item id => details
     */
    public function for(Collection $items, Collection $products, string $locale): array
    {
        $chosen = $items->mapWithKeys(static fn (CartItem $item): array => [$item->id => array_values(array_map(intval(...), $item->configuration['options'] ?? []))]);
        $options = Option::query()->with(['translations', 'group.translations', 'media'])->whereIn('id', $chosen->flatten()->unique()->values()->all())->get()->keyBy('id');
        $products->loadMissing(['media', 'variants.fabricOption.translations', 'variants.fabricOption.group.translations', 'variants.fabricOption.media']);
        $details = [];

        foreach ($items as $item) {
            $values = array_values(array_filter(array_map(static fn (int $id): ?Option => $options->get($id), $chosen->get($item->id, []))));
            usort($values, static fn (Option $left, Option $right): int => [$left->group?->sort_order, $left->option_group_id] <=> [$right->group?->sort_order, $right->option_group_id]);
            $fabric = array_find($values, static fn (Option $value): bool => $value->group?->code_key === OptionGroup::FABRIC_CODE);
            $product = $products->get($item->product_id);

            // A fabric sample carries no option choice: its variant is the fabric, and the line has to say which one.
            if (! $fabric instanceof Option && $product instanceof Product && $product->type === ProductType::FabricSample) {
                $fabric = $product->variants->firstWhere('id', $item->variant_id)?->fabricOption;
                $values = $fabric instanceof Option ? [$fabric] : $values;
            }

            $picture = $this->images->for($fabric?->getFirstMedia(Option::SWATCH_COLLECTION));

            if (! $picture instanceof ResponsiveImage && $product instanceof Product) {
                $picture = $this->productPictures->card($product, (string) $product->translated('name', $locale), $locale);
            }

            $details[$item->id] = [
                'picture' => $picture,
                'colour' => $fabric?->colour_hex,
                'choices' => array_map(fn (Option $value): string => $this->label($value, $locale), $values),
            ];
        }

        return $details;
    }

    private function label(Option $value, string $locale): string
    {
        $fallback = $this->locales->default()->code;
        $group = $value->group;
        $name = (string) ($value->translated('name', $locale) ?? $value->translated('name', $fallback) ?? $value->value_key);
        $heading = $group instanceof OptionGroup ? (string) ($group->translated('name', $locale) ?? $group->translated('name', $fallback) ?? '') : '';

        return $heading === '' ? $name : $heading.': '.$name;
    }
}
