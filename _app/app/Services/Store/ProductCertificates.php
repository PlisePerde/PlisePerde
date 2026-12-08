<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Option;
use App\Models\Product;
use App\Services\Catalog\OfferedOptions;

/**
 * The certificates a product may show (T-02): feature values assigned to it that carry their proving document. A value
 * without a document is still a filter, but never a badge.
 */
final readonly class ProductCertificates
{
    /**
     * @return list<array{name: string, url: string}>
     */
    public function for(Product $product, string $locale): array
    {
        $values = app(OfferedOptions::class)->of($product->id)
            ->filter(static fn (Option $option): bool => $option->group?->is_feature_only === true && $option->group->is_active)
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']]);
        $certificates = [];

        foreach ($values as $value) {
            $document = $value->getFirstMedia(Option::CERTIFICATE_COLLECTION);
            $name = $value->translated('name', $locale);

            if ($document !== null && is_string($name) && $name !== '') {
                $certificates[] = ['name' => $name, 'url' => $document->getUrl()];
            }
        }

        return $certificates;
    }
}
