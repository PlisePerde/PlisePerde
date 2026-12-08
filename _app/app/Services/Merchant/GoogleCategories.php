<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Models\Category;

/**
 * The Google product category written in the feed: the id set on the product's category, else on the nearest parent that has
 * one, else the configured default (merchant-center.md §2). Empty when nothing is mapped, so the column is left empty.
 */
final readonly class GoogleCategories
{
    private const int MAX_DEPTH = 20;

    public function idFor(?Category $category): string
    {
        $depth = 0;

        while ($category instanceof Category && $depth++ < self::MAX_DEPTH) {
            if ($category->google_product_category_id !== null) {
                return (string) $category->google_product_category_id;
            }

            $category = $category->parent_id === null ? null : Category::query()->find($category->parent_id);
        }

        $default = config('merchant.default_google_category');

        return is_int($default) || (is_string($default) && $default !== '') ? (string) $default : '';
    }
}
