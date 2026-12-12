<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Services\Cache\CacheVersions;
use Illuminate\Support\Facades\DB;

/**
 * The name of a promotion as the buyer reads it (KMP-03). The panel requires it in every active language; a promotion without a text
 * in the page language (a row older than that rule, or a generated one) reads as a plain "discount" rather than in another language.
 */
final readonly class PromotionTitles
{
    /**
     * @param  list<int>  $promotionIds
     * @return array<int, string> promotion id => title in the language
     */
    public function for(array $promotionIds, string $locale): array
    {
        $titles = DB::table('promotion_translations')->whereIn('promotion_id', $promotionIds)->where('locale', $locale)->pluck('title', 'promotion_id');
        $named = [];

        foreach ($promotionIds as $id) {
            $named[$id] = (string) ($titles[$id] ?? __('checkout_pricing.discount', locale: $locale));
        }

        return $named;
    }

    /**
     * @return array<string, string> locale => stored title
     */
    public function all(int $promotionId): array
    {
        return DB::table('promotion_translations')->where('promotion_id', $promotionId)->pluck('title', 'locale')
            ->map(static fn (mixed $title): string => (string) $title)->all();
    }

    /**
     * Replaces the stored titles of the given languages; an emptied one is removed, other languages stay.
     *
     * @param  array<string, mixed>  $titles  locale => title
     */
    public function save(int $promotionId, array $titles): void
    {
        $now = now();

        foreach ($titles as $locale => $title) {
            $where = ['promotion_id' => $promotionId, 'locale' => $locale];
            $text = trim((string) $title);

            if ($text === '') {
                DB::table('promotion_translations')->where($where)->delete();
            } elseif (DB::table('promotion_translations')->where($where)->update(['title' => $text, 'updated_at' => $now]) === 0) {
                DB::table('promotion_translations')->insertOrIgnore($where + ['title' => $text, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Query-builder writes fire no model event; the promotion name is printed on guest pages.
        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * The discount of an offer is shown under the offer's own title in every language the offer has.
     */
    public function copyFromOffer(int $offerId, int $promotionId): void
    {
        DB::table('promotion_translations')->where('promotion_id', $promotionId)->delete();
        $this->save($promotionId, DB::table('offer_translations')->where('offer_id', $offerId)->pluck('title', 'locale')->all());
    }
}
