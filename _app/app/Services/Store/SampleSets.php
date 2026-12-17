<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;

/**
 * The fabric sample sets (ADR-0832): every published sample product is one set of a fabric series ("Sade Plise Perde Numune Kumaş
 * Seti" …), and its variants are the fabrics a visitor may order a sample of. The sample page groups its catalogue by these sets.
 */
final readonly class SampleSets
{
    public function __construct(private ContentUrl $urls) {}

    /**
     * The published sets with a name and an address in this language, in the order they were created.
     *
     * @return list<array{id: int, name: string, path: string}>
     */
    public function all(string $locale): array
    {
        $products = Product::query()->withTranslationIn($locale)->where('type', ProductType::FabricSample)->where('status', PublicationStatus::Published)->orderBy('id')->get();
        $slugs = Slug::query()->whereIn('product_id', $products->modelKeys())->where('locale', $locale)->pluck('slug', 'product_id');
        $sets = [];

        foreach ($products as $product) {
            $slug = $slugs->get($product->id);
            $name = trim((string) $product->translated('name', $locale));

            if (is_string($slug) && $name !== '' && $product->isPublishedIn($locale)) {
                $sets[] = ['id' => $product->id, 'name' => $name, 'path' => $this->urls->path($slug, $locale)];
            }
        }

        return $sets;
    }
}
