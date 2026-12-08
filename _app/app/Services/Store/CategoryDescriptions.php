<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Category;

/**
 * Adds the plain text of each category's description and its home tile title to the menu's category items, for the home tiles.
 */
final readonly class CategoryDescriptions
{
    /**
     * @param  list<array<string, mixed>>  $items  menu items, each with its category's public id under `category`
     * @return list<array<string, mixed>>
     */
    public function attach(array $items, string $locale): array
    {
        if ($items === []) {
            return [];
        }

        $rows = Category::query()->withTranslationIn($locale)->whereIn('public_id', array_column($items, 'category'))->get()->keyBy('public_id');
        $plain = static fn (mixed $text): string => trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        return array_map(static function (array $item) use ($rows, $locale, $plain): array {
            $category = $rows->get($item['category']);

            return [...$item,
                'description' => $category === null ? null : ($plain($category->translated('description', $locale)) ?: null),
                'tile_title' => $category === null ? null : ($plain($category->translated('tile_title', $locale)) ?: null),
            ];
        }, $items);
    }
}
