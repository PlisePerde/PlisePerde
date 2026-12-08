<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * The names an admin picks products and categories by in a content form: public id => name in the default language, found by typed
 * text or by the ids of a saved choice. Only a page of matches is read, never the whole catalogue.
 */
final readonly class TranslatedChoices
{
    private const int SEARCH_LIMIT = 50;

    public function __construct(private Locales $locales) {}

    /**
     * @param  array<array-key, string>|null  $publicIds
     * @return array<string, string>
     */
    public function products(?string $search, ?array $publicIds = null): array
    {
        return $this->named('product_translations', 'products', 'product_id', $search, $publicIds);
    }

    /**
     * @param  array<array-key, string>|null  $publicIds
     * @return array<string, string>
     */
    public function categories(?string $search, ?array $publicIds = null): array
    {
        return $this->named('category_translations', 'categories', 'category_id', $search, $publicIds);
    }

    /**
     * @param  array<array-key, string>|null  $publicIds
     * @return array<string, string>
     */
    private function named(string $translations, string $owner, string $foreignKey, ?string $search, ?array $publicIds): array
    {
        $query = DB::table($translations.' as t')->join($owner.' as o', 'o.id', '=', 't.'.$foreignKey)->where('t.locale', $this->locales->default()->code);

        if ($publicIds !== null) {
            $query->whereIn('o.public_id', $publicIds);
        } else {
            $query->where('t.name', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $search).'%');
        }

        return $query->orderBy('t.name')->limit(self::SEARCH_LIMIT)->pluck('t.name', 'o.public_id')->map(static fn (mixed $name): string => (string) $name)->all();
    }
}
