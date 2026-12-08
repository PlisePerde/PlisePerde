<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Facades\DB;

/**
 * The ready safety texts a product page shows: cords and chains near children (H-03), and the disposal of electrical parts
 * and batteries (H-07). The child safety notice links to the shop's own page once that page is published.
 */
final readonly class ProductSafetyNotices
{
    public function __construct(private ContentUrl $urls) {}

    /**
     * @return list<array{key: string, text: string, url: string|null}>
     */
    public function for(Product $product, string $locale): array
    {
        $notices = [];

        if ($product->has_cords) {
            $notices[] = ['key' => 'cords', 'text' => (string) __('product_safety.cords', [], $locale), 'url' => $this->page($locale)];
        }

        if ($product->has_electrics) {
            $notices[] = ['key' => 'electrics', 'text' => (string) __('product_safety.electrics', [], $locale), 'url' => null];
        }

        return $notices;
    }

    private function page(string $locale): ?string
    {
        $slug = config('content.child_safety_page.'.$locale);

        if (! is_string($slug)) {
            return null;
        }

        $published = DB::table('slugs')->join('pages', 'pages.id', '=', 'slugs.page_id')->where('slugs.locale', $locale)->where('slugs.slug', $slug)
            ->where('pages.status', PublicationStatus::Published->value)->exists();

        return $published ? $this->urls->path($slug, $locale) : null;
    }
}
