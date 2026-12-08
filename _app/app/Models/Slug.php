<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use App\Observers\SlugObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $locale
 * @property string $slug
 * @property int|null $product_id
 * @property int|null $category_id
 * @property int|null $page_id
 * @property int|null $post_id
 * @property string|null $route_key
 * @property string|null $short_link_target
 * @property int $click_count
 * @property Carbon|null $last_clicked_at
 * @property Carbon|null $expires_at
 * @property bool $is_reserved
 */
#[ObservedBy([ListingCacheObserver::class, SlugObserver::class])]
#[Fillable(['locale', 'slug', 'product_id', 'category_id', 'page_id', 'post_id', 'route_key', 'short_link_target', 'expires_at', 'is_reserved'])]
final class Slug extends Model
{
    protected function casts(): array
    {
        return ['is_reserved' => 'boolean', 'last_clicked_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    /**
     * A short link whose end has passed (BY-03); other slugs never end.
     */
    public function hasExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * The slug one content record has in a language, an empty string when it has none.
     *
     * @param  'product_id'|'category_id'|'page_id'|'post_id'  $column
     */
    public static function valueOf(string $column, int $id, string $locale): string
    {
        return (string) self::query()->where($column, $id)->where('locale', $locale)->value('slug');
    }

    /**
     * @param  array<int, int>  $productIds
     * @return Collection<int, string> product id => slug
     */
    public static function ofProducts(array $productIds, string $locale): Collection
    {
        return self::query()->whereIn('product_id', $productIds)->where('locale', $locale)->pluck('slug', 'product_id');
    }
}
