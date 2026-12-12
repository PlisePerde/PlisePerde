<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Models\Locale;
use App\Models\Offer;
use App\Services\Audit\AuditLogger;
use App\Services\Cache\CacheVersions;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * Persists an offer, its text in every active language and the promotion behind its own discount in one transaction. The default
 * language text is required; another language is stored when its title is filled in and removed when it is emptied.
 */
final readonly class OfferWriter
{
    private const int BASIS_POINTS_PER_PERCENT = 100;

    public function __construct(private Locales $locales, private OfferPromotionSync $promotions, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(?Offer $offer, array $data): Offer
    {
        return DB::transaction(function () use ($offer, $data): Offer {
            $attributes = [
                'kind' => $data['kind'],
                'placement' => $data['placement'],
                'trigger_product_id' => $data['trigger_product_id'] ?? null,
                'trigger_category_id' => $data['trigger_category_id'] ?? null,
                'offer_product_id' => $data['offer_product_id'],
                'discount_bp' => $this->basisPoints($data['discount_percent'] ?? null),
                'zone_id' => $data['zone_id'] ?? null,
                'customer_group_id' => $data['customer_group_id'] ?? null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ];

            // An update that does not carry the position (a form without the field, an import) keeps the one the offer has.
            if (array_key_exists('sort_order', $data) || ! $offer instanceof Offer) {
                $attributes['sort_order'] = (int) ($data['sort_order'] ?? 0);
            }

            $before = $offer instanceof Offer ? array_intersect_key($offer->getAttributes(), $attributes) : [];

            if ($offer instanceof Offer) {
                $offer->update($attributes);
            } else {
                $offer = Offer::query()->create($attributes);
            }

            $this->audit->record('promotion', $before === [] ? 'created' : 'updated', 'Offer saved', ['offer_id' => $offer->id, 'old' => $before, 'new' => $attributes, 'title' => (string) $data['title']], $offer);

            DB::table('offer_translations')->updateOrInsert(
                ['offer_id' => $offer->id, 'locale' => $this->locales->default()->code],
                ['title' => $data['title'], 'body' => ($data['body'] ?? null) ?: null],
            );
            $this->saveOtherLanguages($offer, (array) ($data['translations'] ?? []));
            $this->promotions->sync($offer, (string) $data['title']);
            // Offer texts are written with the query builder (no model event) and shown on guest pages.
            app(CacheVersions::class)->bumpContentAfterCommit();

            return $offer;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function formState(Offer $offer): array
    {
        $default = $this->locales->default()->code;
        $rows = DB::table('offer_translations')->where('offer_id', $offer->id)->get()->keyBy('locale');
        $text = $rows->get($default);
        $translations = [];

        foreach ($this->otherLocales() as $locale) {
            $row = $rows->get($locale->code);
            $translations[$locale->code] = ['title' => $row?->title, 'body' => $row?->body];
        }

        return ['title' => $text?->title, 'body' => $text?->body, 'discount_percent' => $offer->discount_bp === null ? null : intdiv($offer->discount_bp, self::BASIS_POINTS_PER_PERCENT), 'translations' => $translations];
    }

    /**
     * @param  array<string, mixed>  $translations  locale code => title and body
     */
    private function saveOtherLanguages(Offer $offer, array $translations): void
    {
        foreach ($this->otherLocales() as $locale) {
            $title = trim((string) ($translations[$locale->code]['title'] ?? ''));
            $where = ['offer_id' => $offer->id, 'locale' => $locale->code];

            if ($title === '') {
                DB::table('offer_translations')->where($where)->delete();

                continue;
            }

            DB::table('offer_translations')->updateOrInsert($where, ['title' => $title, 'body' => (($translations[$locale->code]['body'] ?? null) ?: null)]);
        }
    }

    /**
     * @return list<Locale>
     */
    public function otherLocales(): array
    {
        $default = $this->locales->default()->code;

        return array_values($this->locales->active()->reject(static fn (Locale $locale): bool => $locale->code === $default)->all());
    }

    private function basisPoints(mixed $percent): ?int
    {
        return is_numeric($percent) && (int) $percent > 0 ? (int) $percent * self::BASIS_POINTS_PER_PERCENT : null;
    }
}
