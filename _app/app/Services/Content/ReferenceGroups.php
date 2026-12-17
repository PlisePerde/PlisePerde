<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Models\Page;
use Illuminate\Support\Facades\DB;
use Locale;

/**
 * The reference groups the References page shows in a language (spec 098, ADR-0823): the gallery group structure of the page, each
 * logo with the brand's name and, for a European brand, its country. Both come from the logo's title in the language, written
 * "Brand — Country" in the panel; a title without the separator is the brand alone. A country named as intl names one of the shop's
 * countries in that language also gets its ISO 3166-1 code, for the structured data.
 */
final readonly class ReferenceGroups
{
    public const string COUNTRY_SEPARATOR = ' — ';

    public function __construct(private GalleryGroups $groups) {}

    /**
     * @return list<array{key: string, name: string, count: int, detailed: bool, logos: list<array{name: string, note: ?string, country_code: ?string, image: ResponsiveImage}>}>
     */
    public function forPage(Page $page, string $locale): array
    {
        $groups = [];
        $codes = $this->countryCodes($locale);

        foreach ($this->groups->forPage($page, $locale) as $group) {
            $logos = array_map(function (ResponsiveImage $image) use ($codes): array {
                $label = $this->label($image);

                return ['image' => $image, ...$label, 'country_code' => $label['note'] === null ? null : ($codes[$label['note']] ?? null)];
            }, $group['pictures']);

            // A group whose logos carry a country is drawn with a caption under each logo; a plain one shows the logos only.
            $groups[] = ['key' => $group['key'], 'name' => $group['name'], 'count' => $group['count'], 'detailed' => array_filter(array_column($logos, 'note')) !== [], 'logos' => $logos];
        }

        return $groups;
    }

    /**
     * How many cells the last row of a grid still needs: the wall closes its row so no hole is left (DS-45t); 0 when the row is full.
     */
    public static function rest(int $count, int $columns): int
    {
        return $count % $columns === 0 ? 0 : $columns - $count % $columns;
    }

    /**
     * The shop's countries by their name in the language (Türkiye, the member states, the United States; panel: Countries).
     *
     * @return array<string, string> name => code
     */
    private function countryCodes(string $locale): array
    {
        $codes = [];

        foreach (DB::table('countries')->pluck('code') as $code) {
            $name = Locale::getDisplayRegion('-'.$code, $locale);

            if (is_string($code) && $name !== false && $name !== '') {
                $codes[$name] = $code;
            }
        }

        return $codes;
    }

    /**
     * @return array{name: string, note: ?string}
     */
    private function label(ResponsiveImage $image): array
    {
        $title = trim($image->title !== '' ? $image->title : $image->alt);
        $parts = explode(self::COUNTRY_SEPARATOR, $title, 2);

        return ['name' => trim($parts[0]), 'note' => isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : null];
    }
}
