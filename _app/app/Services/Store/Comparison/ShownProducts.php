<?php

declare(strict_types=1);

namespace App\Services\Store\Comparison;

use App\Models\Product;
use App\Services\Store\NewArrivals;

/**
 * The products behind the public ids a browser sends to the comparison and the quick view: the ids are checked, and only products a
 * card can be built for (published, with an address and a price in the language) come back, each with its card data.
 */
final readonly class ShownProducts
{
    private const string PUBLIC_ID = '/^[0-9A-HJKMNP-TV-Z]{26}$/';

    public function __construct(private NewArrivals $cards) {}

    /**
     * @param  array<array-key, mixed>  $publicIds
     * @return list<string> well-formed ids without repeats, in the order sent, up to the limit
     */
    public function ids(array $publicIds, int $limit): array
    {
        $wellFormed = array_filter($publicIds, static fn (mixed $id): bool => is_string($id) && preg_match(self::PUBLIC_ID, $id) === 1);

        return array_slice(array_values(array_unique($wellFormed)), 0, $limit);
    }

    /**
     * @param  list<string>  $publicIds
     * @return list<array{card: array<string, mixed>, product: Product}> in the order of the ids
     */
    public function find(array $publicIds): array
    {
        if ($publicIds === []) {
            return [];
        }

        $cards = $this->cards->forPublicIds($publicIds, app()->getLocale(), count($publicIds));
        $products = Product::query()->with(['translations', 'media'])->whereIn('id', array_column($cards, 'id'))->get()->keyBy('id');
        $found = [];

        foreach ($cards as $card) {
            $product = $products->get($card['id']);

            if ($product instanceof Product) {
                $found[] = ['card' => $card, 'product' => $product];
            }
        }

        return $found;
    }
}
