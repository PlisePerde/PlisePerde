<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Support\Facades\DB;

/**
 * The full address of a product page in one language, for messages sent about that product.
 */
final readonly class ProductAddress
{
    public function __construct(private ContentUrl $urls) {}

    /**
     * @return string|null null when the product has no address in that language
     */
    public function absolute(int $productId, string $locale): ?string
    {
        $slug = DB::table('slugs')->where('product_id', $productId)->where('locale', $locale)->value('slug');

        return is_string($slug) ? $this->urls->absolute($slug, $locale) : null;
    }
}
