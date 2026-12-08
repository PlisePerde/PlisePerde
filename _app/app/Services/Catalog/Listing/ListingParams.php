<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\ValueObjects\Dimensions;
use Illuminate\Support\Facades\Lang;

/**
 * Query parameter names and sort values per language (LST-06), and the one place raw URL strings become a ListingState
 * (LST-10: fixed parameter order, sorted comma lists, defaults left out).
 */
final class ListingParams
{
    /**
     * Internal key => default value, in the canonical URL order.
     *
     * @var array<string, string>
     */
    public const array KEYS = [
        'color' => '', 'light' => '', 'mechanism' => '', 'fabric' => '', 'mounting' => '', 'features' => '',
        'min' => '', 'max' => '', 'stock' => '', 'sale' => '', 'rating' => '',
        'width' => '', 'height' => '', 'sort' => '', 'page' => '',
    ];

    public function name(string $key, string $locale): string
    {
        return $this->line('params.'.$key, $locale);
    }

    /**
     * The URL value a sort key has in a language.
     */
    public function sortValue(string $sortKey, string $locale): string
    {
        return $this->line('sort_values.'.$sortKey, $locale);
    }

    public function lightSlug(string $lightKey, string $locale): string
    {
        return $this->line('light_values.'.$lightKey, $locale);
    }

    /**
     * Raw internal-key strings from a request query that uses this language's parameter names.
     *
     * @param  array<array-key, mixed>  $query
     * @return array<string, string>
     */
    public function rawFromQuery(array $query, string $locale): array
    {
        $raw = [];

        foreach (array_keys(self::KEYS) as $key) {
            $value = $query[$this->name($key, $locale)] ?? null;
            $raw[$key] = is_string($value) ? $value : '';
        }

        return $raw;
    }

    /**
     * @param  array<string, string>  $raw  internal key => URL string (sort is the language's sort value)
     */
    public function state(array $raw, string $locale): ListingState
    {
        $values = [];

        foreach (ListingState::OPTION_FACETS as $facet) {
            $slugs = array_values(array_unique(array_filter(array_map(trim(...), explode(',', $raw[$facet] ?? '')), static fn (string $slug): bool => preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) === 1)));
            sort($slugs);

            if ($slugs !== []) {
                $values[$facet] = $slugs;
            }
        }

        $min = $this->whole($raw['min'] ?? '');
        $max = $this->whole($raw['max'] ?? '');

        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $rating = (int) ($raw['rating'] ?? 0);
        $thresholds = config()->array('listing.rating_thresholds');
        $minorPerUnit = config()->integer('pricing.minor_per_unit');

        return new ListingState(
            $values,
            $min === null ? null : $min * $minorPerUnit,
            $max === null ? null : $max * $minorPerUnit,
            $this->flag($raw['stock'] ?? ''),
            $this->flag($raw['sale'] ?? ''),
            in_array($rating, $thresholds, true) ? $rating : 0,
            $this->sizeMm($raw['width'] ?? ''),
            $this->sizeMm($raw['height'] ?? ''),
            $this->sortKey($raw['sort'] ?? '', $locale),
            max(1, $this->whole((string) ($raw['page'] ?? '')) ?? 1),
        );
    }

    /**
     * Whether both price limits are numbers and the lower one is above the upper one.
     *
     * @param  array<string, string>  $raw
     */
    public function hasReversedPriceRange(array $raw): bool
    {
        $min = $this->whole($raw['min'] ?? '');
        $max = $this->whole($raw['max'] ?? '');

        return $min !== null && $max !== null && $min > $max;
    }

    /**
     * The canonical query of a state in a language: parameters in table order, defaults left out.
     *
     * @return array<string, string>
     */
    public function query(ListingState $state, string $locale): array
    {
        $parts = [];

        foreach (ListingState::OPTION_FACETS as $facet) {
            $parts[$facet] = implode(',', $state->selected($facet));
        }

        $parts['min'] = $state->minMinor === null ? '' : (string) intdiv($state->minMinor, config()->integer('pricing.minor_per_unit'));
        $parts['max'] = $state->maxMinor === null ? '' : (string) intdiv($state->maxMinor, config()->integer('pricing.minor_per_unit'));
        $parts['stock'] = $state->inStock ? '1' : '';
        $parts['sale'] = $state->onSale ? '1' : '';
        $parts['rating'] = $state->minRating > 0 ? (string) $state->minRating : '';
        $parts['width'] = $state->widthMm === null ? '' : (string) intdiv($state->widthMm, 10);
        $parts['height'] = $state->heightMm === null ? '' : (string) intdiv($state->heightMm, 10);
        $parts['sort'] = $state->isDefaultSort() ? '' : $this->sortValue($state->sort, $locale);
        $parts['page'] = $state->page > 1 ? (string) $state->page : '';

        $query = [];

        foreach ($parts as $key => $value) {
            if ($value !== '') {
                $query[$this->name($key, $locale)] = $value;
            }
        }

        return $query;
    }

    private function sortKey(string $value, string $locale): string
    {
        foreach (config()->array('listing.sorts') as $key) {
            if (is_string($key) && $this->sortValue($key, $locale) === $value) {
                return $key;
            }
        }

        return config()->string('listing.default_sort');
    }

    private function whole(string $value): ?int
    {
        return preg_match('/^\d{1,'.config()->integer('listing.max_digits').'}$/', $value) === 1 ? (int) $value : null;
    }

    private function flag(string $value): bool
    {
        return in_array($value, ['1', 'true'], true);
    }

    private function sizeMm(string $value): ?int
    {
        $cm = $this->whole($value);

        return $cm !== null && $cm >= 1 && $cm <= config()->integer('listing.max_size_cm') ? $cm * Dimensions::MM_PER_CM : null;
    }

    private function line(string $key, string $locale): string
    {
        return (string) Lang::get('listing.'.$key, [], $locale);
    }
}
