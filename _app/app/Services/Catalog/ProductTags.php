<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Services\Seo\FoldedText;
use Illuminate\Support\Facades\DB;

/**
 * The free-text tags of a product (docs/adr/0176): read for the editor and the bulk price scope, replaced as a whole on save.
 * A tag is trimmed, kept at most {@see self::MAX_LENGTH} characters, and a duplicate (same letters, ignoring case and accents) is stored once.
 */
final class ProductTags
{
    public const int MAX_LENGTH = 50;

    /** Tags are compared with Turkish case rules and without accents, as the database's unique index does. */
    private const string CASE_LOCALE = 'tr';

    /**
     * @return list<string>
     */
    public function for(int $productId): array
    {
        return array_values(array_map(strval(...), DB::table('product_tags')->where('product_id', $productId)->orderBy('tag')->pluck('tag')->all()));
    }

    /**
     * @param  array<int, mixed>  $tags
     */
    public function sync(int $productId, array $tags): void
    {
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

        DB::transaction(static function () use ($productId, $clean): void {
            DB::table('product_tags')->where('product_id', $productId)->whereNotIn('tag', $clean)->delete();
            $kept = DB::table('product_tags')->where('product_id', $productId)->pluck('tag')->all();

            foreach (array_diff($clean, $kept) as $tag) {
                DB::table('product_tags')->insert(['product_id' => $productId, 'tag' => $tag]);
            }
        });
    }

    /**
     * Every distinct tag in the catalogue, for the bulk price scope select.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $tags = array_map(strval(...), DB::table('product_tags')->distinct()->orderBy('tag')->pluck('tag')->all());

        return array_combine($tags, $tags);
    }
}
