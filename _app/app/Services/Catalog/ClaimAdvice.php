<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;
use App\Services\Content\RichText;
use App\Services\Seo\FoldedText;

/**
 * Environmental and energy claims found in a product's texts (H-06). They are advice to the editor, never a block: the shop
 * may keep a claim it can prove.
 */
final readonly class ClaimAdvice
{
    private const array FIELDS = ['name', 'short_description', 'description'];

    /**
     * @return list<string> one line per language that makes a claim
     */
    public function for(Product $product): array
    {
        $advice = [];

        foreach ($product->translations()->get() as $translation) {
            $locale = (string) $translation->getAttribute('locale');
            $text = FoldedText::of(RichText::plain(implode(' ', array_map(static fn (string $field): string => (string) $translation->getAttribute($field), self::FIELDS))), $locale);
            $found = array_values(array_filter(
                array_map(strval(...), (array) config('content.claim_terms.'.$locale, [])),
                static fn (string $term): bool => preg_match('/(?<![\p{L}\p{N}])'.preg_quote(FoldedText::of($term, $locale), '/').'/u', $text) === 1,
            ));

            if ($found !== []) {
                $advice[] = (string) __('admin.catalog.claim_advice', ['language' => $locale, 'words' => implode(', ', $found)]);
            }
        }

        return $advice;
    }
}
