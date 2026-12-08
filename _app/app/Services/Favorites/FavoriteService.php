<?php

declare(strict_types=1);

namespace App\Services\Favorites;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\StartingPrice;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Facades\DB;

/**
 * Favourite products. A member's list lives in the database; a guest's lives in the browser and joins the member's list
 * when they sign in (MUS-19). Only published products can be favourites, and every public id coming from outside is
 * checked against the catalogue.
 */
final readonly class FavoriteService
{
    public const int LIMIT = 200;

    public function __construct(private ContentUrl $urls, private StartingPrice $prices, private MoneyFormatter $money) {}

    /**
     * @return bool the new state: true when the product is now a favourite
     */
    public function toggle(int $userId, string $productPublicId): bool
    {
        $productId = $this->publishedIds([$productPublicId])[0] ?? null;

        if ($productId === null) {
            return false;
        }

        return DB::transaction(function () use ($userId, $productId): bool {
            $this->lockList($userId);

            if (DB::table('favorites')->where('user_id', $userId)->where('product_id', $productId)->delete() > 0) {
                return false;
            }

            if (DB::table('favorites')->where('user_id', $userId)->count() >= self::LIMIT) {
                return false;
            }

            DB::table('favorites')->insertOrIgnore(['user_id' => $userId, 'product_id' => $productId, 'created_at' => now()]);

            return true;
        });
    }

    /**
     * Adds the guest's browser favourites to the member's list; unknown or unpublished ids are dropped.
     *
     * @param  list<string>  $productPublicIds
     * @return list<string> public ids of all the member's favourites afterwards
     */
    public function merge(int $userId, array $productPublicIds): array
    {
        $productIds = $this->publishedIds(array_slice($productPublicIds, 0, self::LIMIT));

        DB::transaction(function () use ($userId, $productIds): void {
            $this->lockList($userId);
            $room = self::LIMIT - DB::table('favorites')->where('user_id', $userId)->count();

            foreach (array_slice($productIds, 0, max(0, $room)) as $productId) {
                DB::table('favorites')->insertOrIgnore(['user_id' => $userId, 'product_id' => $productId, 'created_at' => now()]);
            }
        });

        return array_values(array_map(strval(...), DB::table('favorites as f')->join('products as p', 'p.id', '=', 'f.product_id')->where('f.user_id', $userId)->orderByDesc('f.id')->pluck('p.public_id')->all()));
    }

    /**
     * What a visitor's favourites are right now, newest first and without writing anything: the ids their browser still keeps
     * (a guest's whole list, or what has not joined the account yet) before the member's stored list.
     *
     * @param  array<array-key, mixed>  $browserIds
     * @return list<string> at most LIMIT well-formed public ids; whether they are published is the card builder's question
     */
    public function visitorList(?int $userId, array $browserIds): array
    {
        $stored = $userId === null ? [] : array_map(strval(...), DB::table('favorites as f')->join('products as p', 'p.id', '=', 'f.product_id')->where('f.user_id', $userId)->orderByDesc('f.id')->pluck('p.public_id')->all());
        $wellFormed = array_filter($browserIds, static fn (mixed $id): bool => is_string($id) && preg_match('/^[0-9A-Za-z]{26}$/', $id) === 1);

        return array_slice(array_values(array_unique([...$wellFormed, ...$stored])), 0, self::LIMIT);
    }

    /**
     * Cards for the favourites page, in the given order, for the language of the request.
     *
     * @param  list<string>  $productPublicIds
     * @return list<array{id: string, name: string, url: string, price: string|null}>
     */
    public function cards(array $productPublicIds, string $locale): array
    {
        $publicIds = array_slice($productPublicIds, 0, self::LIMIT);
        $products = Product::query()->withTranslationIn($locale)->whereIn('public_id', $publicIds)->where('status', PublicationStatus::Published)->get()->keyBy('public_id');
        $slugs = Slug::query()->whereIn('product_id', $products->pluck('id'))->where('locale', $locale)->pluck('slug', 'product_id');
        $display = app(PriceDisplay::class);
        $zone = $display->zone();
        $cards = [];

        foreach ($publicIds as $publicId) {
            $product = $products->get($publicId);
            $slug = $product instanceof Product ? $slugs->get($product->id) : null;

            if (! $product instanceof Product || ! is_string($slug) || ! $product->isPublishedIn($locale)) {
                continue;
            }

            $price = $this->prices->for($product);
            $cards[] = [
                'id' => $product->public_id, 'name' => (string) $product->translated('name', $locale), 'url' => $this->urls->path($slug, $locale),
                'price' => $price instanceof PriceBreakdown ? $this->money->format($display->money($display->shown($price->unitNetMinor, $product, $zone, $price->enteredUnitMinor), $zone), $locale) : null,
            ];
        }

        return $cards;
    }

    /**
     * The ids of the published products among the given public ids, in the order given, without repeats.
     *
     * @param  list<string>  $publicIds
     * @return list<int>
     */
    private function publishedIds(array $publicIds): array
    {
        $wellFormed = array_values(array_unique(array_filter($publicIds, static fn (string $id): bool => preg_match('/^[0-9A-Z]{26}$/', $id) === 1)));

        if ($wellFormed === []) {
            return [];
        }

        $byPublicId = Product::query()->whereIn('public_id', $wellFormed)->where('status', PublicationStatus::Published)->pluck('id', 'public_id');

        return array_values(array_filter(array_map(static fn (string $id): ?int => $byPublicId->has($id) ? (int) $byPublicId->get($id) : null, $wellFormed), static fn (?int $id): bool => $id !== null));
    }

    /**
     * Serialises changes to one member's list, so two simultaneous requests cannot both pass the limit check.
     */
    private function lockList(int $userId): void
    {
        DB::table('users')->where('id', $userId)->lockForUpdate()->first(['id']);
    }
}
