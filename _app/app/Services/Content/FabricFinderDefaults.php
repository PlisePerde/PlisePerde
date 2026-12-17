<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Category;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Store\SamplePage;

/**
 * The fabric finder block a home page starts with (spec 094): which category answers which need is fixed here, the words of every
 * language come from `database/seeders/data/home/fabric-finder.json`. Categories are found by their address in the default language
 * and stored by public id, so every language points at the same category. Without all five categories there is no block.
 */
final readonly class FabricFinderDefaults
{
    /** Category key => its address in the default language. */
    private const array CATEGORIES = [
        'plain' => 'duz-plise-perde',
        'blackout' => 'blackout-plise-perde',
        'day_night' => 'gece-gunduz-plise-perde',
        'honeycomb' => 'honeycomb-plise-perde',
        'duet' => 'duet-plise-perde',
    ];

    /** One entry per need: its icon, whether it is the most chosen, and its picks as [category key, light class]. */
    private const array NEEDS = [
        ['icon' => 'sun', 'popular' => true, 'picks' => [['plain', null]]],
        ['icon' => 'moon', 'popular' => false, 'picks' => [['blackout', null], ['day_night', null]]],
        ['icon' => 'eye', 'popular' => false, 'picks' => [['plain', 'sheer'], ['day_night', null]]],
        ['icon' => 'eye-slash', 'popular' => false, 'picks' => [['day_night', null], ['plain', 'semi_blackout']]],
        ['icon' => 'cloud', 'popular' => false, 'picks' => [['duet', null], ['plain', 'sheer']]],
        ['icon' => 'fire', 'popular' => false, 'picks' => [['honeycomb', null], ['duet', null]]],
    ];

    public function __construct(private Locales $locales, private SamplePage $samples) {}

    /**
     * @return array<string, mixed>|null null when the words or one of the categories is missing
     */
    public function block(string $locale): ?array
    {
        $words = $this->words($locale);
        $categories = $this->categoryIds();

        if ($words === null || $categories === null) {
            return null;
        }

        $needs = [];

        foreach (self::NEEDS as $index => $need) {
            $text = $words['needs'][$index] ?? null;

            if (! is_array($text)) {
                return null;
            }

            $picks = [];

            foreach ($need['picks'] as $position => [$category, $light]) {
                $picks[] = ['category_id' => $categories[$category], 'light' => $light, 'reason' => (string) ($text['reasons'][$position] ?? '')];
            }

            $needs[] = ['icon' => $need['icon'], 'title' => (string) $text['title'], 'text' => (string) $text['text'], 'popular' => $need['popular'], 'picks' => $picks];
        }

        return array_filter(['type' => HomeFabricFinder::TYPE, 'intro' => (string) $words['intro'], 'sample_url' => $this->sampleUrl($locale), 'needs' => $needs], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function words(string $locale): ?array
    {
        $all = json_decode((string) file_get_contents(database_path('seeders/data/home/fabric-finder.json')), true, flags: JSON_THROW_ON_ERROR);

        return is_array($all) && is_array($all[$locale] ?? null) ? $all[$locale] : null;
    }

    /**
     * @return array<string, string>|null category key => public id
     */
    private function categoryIds(): ?array
    {
        $default = $this->locales->default()->code;
        $ids = [];

        foreach (self::CATEGORIES as $key => $slug) {
            $categoryId = Slug::query()->where('locale', $default)->where('slug', $slug)->whereNotNull('category_id')->value('category_id');
            $publicId = $categoryId === null ? null : Category::query()->whereKey($categoryId)->value('public_id');

            if (! is_string($publicId)) {
                return null;
            }

            $ids[$key] = $publicId;
        }

        return $ids;
    }

    /**
     * The free sample page in the language (the sample service page, found by its service and not by an address that can change,
     * ADR-0831), when it is published there.
     */
    private function sampleUrl(string $locale): ?string
    {
        return $this->samples->path($locale);
    }
}
