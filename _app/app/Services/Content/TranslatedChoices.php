<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Services\Localization\Locales;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The names an admin picks products, categories and pages by in a content form: public id => name in the default language, found by typed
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
     * Published pages only: a link to a draft would lead the visitor to a missing page.
     *
     * @param  array<array-key, string>|null  $publicIds
     * @return array<string, string>
     */
    public function pages(?string $search, ?array $publicIds = null): array
    {
        return $this->named('page_translations', 'pages', 'page_id', $search, $publicIds, 'title', static fn (Builder $query): Builder => $query->where('o.status', PublicationStatus::Published->value));
    }

    /**
     * @param  array<array-key, string>|null  $publicIds
     * @param  (callable(Builder): Builder)|null  $scope
     * @return array<string, string>
     */
    private function named(string $translations, string $owner, string $foreignKey, ?string $search, ?array $publicIds, string $column = 'name', ?callable $scope = null): array
    {
        $query = DB::table($translations.' as t')->join($owner.' as o', 'o.id', '=', 't.'.$foreignKey)->where('t.locale', $this->locales->default()->code);

        if ($scope !== null) {
            $query = $scope($query);
        }

        if ($publicIds !== null) {
            $query->whereIn('o.public_id', $publicIds);
        } else {
            $query->where('t.'.$column, 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $search).'%');
        }

        return $query->orderBy('t.'.$column)->limit(self::SEARCH_LIMIT)->pluck('t.'.$column, 'o.public_id')->map(static fn (mixed $name): string => (string) $name)->all();
    }
}
