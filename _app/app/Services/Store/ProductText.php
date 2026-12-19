<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;
use App\Services\Cache\RequestMemo;
use App\Services\Catalog\PrimaryCategory;
use App\Services\Content\RichText;
use Illuminate\Support\Facades\DB;

/**
 * The texts of a product that its meta tags, structured data and mirrors fall back to, in one order: short description, long
 * description, primary category description (SEO-11, §5.1 of structured-data.md).
 */
final readonly class ProductText
{
    public function __construct(private PrimaryCategory $primaryCategory, private RequestMemo $memo) {}

    /**
     * @return list<string|null>
     */
    public function descriptions(Product $product, string $locale): array
    {
        $category = $this->memo->remember('primary-category-description:'.$product->id.':'.$locale, function () use ($product, $locale): mixed {
            $categoryId = $this->primaryCategory->idOf($product);

            return $categoryId === null ? null : DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $locale)->value('description');
        });

        return [
            $this->text($product->translated('short_description', $locale)),
            $this->text($product->translated('description', $locale)),
            $this->text($category),
        ];
    }

    /**
     * The short description (else the long one) as one line of plain text.
     */
    public function short(Product $product, string $locale): ?string
    {
        [$short, $long] = $this->descriptions($product, $locale);

        return $this->plain($short) ?? $this->plain($long);
    }

    /**
     * The description of the product's primary category as one line of plain text.
     */
    public function ofPrimaryCategory(Product $product, string $locale): ?string
    {
        return $this->plain($this->descriptions($product, $locale)[2]);
    }

    /**
     * The line under the product heading: only when the language has text for it.
     */
    public function tagline(Product $product, string $locale): ?string
    {
        return $this->plain((string) $product->translated('tagline', $locale));
    }

    public function plain(?string $text): ?string
    {
        $plain = trim((string) preg_replace('/\s+/u', ' ', RichText::plain($text)));

        return $plain === '' ? null : $plain;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && RichText::plain($value) !== '' ? RichText::plain($value) : null;
    }
}
