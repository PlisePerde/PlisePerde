<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Services\Localization\Locales;
use App\Services\Seo\FoldedText;
use Illuminate\Support\Facades\DB;

/**
 * The free-text tags of a product (docs/adr/0176), kept per language: read for the editor and the page, replaced as a whole on save.
 * The bulk price scope and the campaign targeting pick a tag from the default language's list. A tag is trimmed, kept at most {@see self::MAX_LENGTH} characters, and a duplicate (same letters, ignoring case and accents) is stored once.
 */
final class ProductTags
{
    public const int MAX_LENGTH = 50;

    public function __construct(private Locales $locales) {}

    /** Tags are compared with Turkish case rules and without accents, as the database's unique index does. */
    private const string CASE_LOCALE = 'tr';

    /**
     * @param  string|null  $locale  the language of the tags; the default language when none is named
     * @return list<string>
     */
    public function for(int $productId, ?string $locale = null): array
    {
        return array_values(array_map(strval(...), DB::table('product_tags')->where('product_id', $productId)->where('locale', $locale ?? $this->defaultCode())->orderBy('tag')->pluck('tag')->all()));
    }

    /**
     * Every language's tags of the product, for the editor's language tabs.
     *
     * @return array<string, list<string>> language code => tags
     */
    public function byLocale(int $productId): array
    {
        $tags = [];

        foreach (DB::table('product_tags')->where('product_id', $productId)->orderBy('tag')->get(['locale', 'tag']) as $row) {
            $tags[(string) $row->locale][] = (string) $row->tag;
        }

        return $tags;
    }

    /**
     * Saves what the editor typed: a plain list is the default language's tags, a list per language code replaces each named language's tags.
     *
     * @param  array<int|string, mixed>  $tags
     */
    public function syncAll(int $productId, array $tags): void
    {
        if (array_is_list($tags)) {
            $this->sync($productId, $tags);

            return;
        }

        $known = $this->locales->codes();

        foreach ($tags as $locale => $list) {
            if (in_array((string) $locale, $known, true)) {
                $this->sync($productId, array_values((array) $list), (string) $locale);
            }
        }
    }

    /**
     * @param  array<int, mixed>  $tags
     */
    public function sync(int $productId, array $tags, ?string $locale = null): void
    {
        $locale ??= $this->defaultCode();
        $clean = [];
        $seen = [];

        foreach ($tags as $tag) {
            $value = mb_substr(trim((string) $tag), 0, self::MAX_LENGTH);
            $key = FoldedText::of($value, self::CASE_LOCALE);

            if ($value !== '' && ! isset($seen[$key])) {
                $seen[$key] = true;
                $clean[] = $value;
            }
        }

        DB::transaction(static function () use ($productId, $locale, $clean): void {
            DB::table('product_tags')->where('product_id', $productId)->where('locale', $locale)->whereNotIn('tag', $clean)->delete();
            $kept = DB::table('product_tags')->where('product_id', $productId)->where('locale', $locale)->pluck('tag')->all();

            foreach (array_diff($clean, $kept) as $tag) {
                DB::table('product_tags')->insert(['product_id' => $productId, 'locale' => $locale, 'tag' => $tag]);
            }
        });
    }

    /**
     * Every distinct tag of the default language in the catalogue, for the bulk price scope and the campaign targeting selects.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $tags = array_map(strval(...), DB::table('product_tags')->where('locale', $this->defaultCode())->distinct()->orderBy('tag')->pluck('tag')->all());

        return array_combine($tags, $tags);
    }

    private function defaultCode(): string
    {
        return $this->locales->default()->code;
    }
}
