<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The sample sets say plainly, in every language and in words of their own, that their fabrics are free, travel free, that one
 * order takes up to five of them and that the made-to-measure blind is ordered after the choice (user decision 18.12.2026,
 * ADR-0834). Their tagline, short and long description, meta title, meta description and FAQ are rewritten so no set repeats
 * another set, its series' category or the sample service page; the category's FAQ says "up to five" instead of an ambiguous limit.
 *
 * The texts live in `database/seeders/data/fabric-samples/sample-sets.json`, which M559 reads on a fresh install; this migration
 * brings an existing shop to the same text. A set or category the shop does not have is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $data = json_decode((string) file_get_contents(database_path('seeders/data/fabric-samples/sample-sets.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            foreach ($data['sets'] as $set) {
                $productId = $this->ownerOf('product_id', (string) $set['slugs']['tr']);

                if ($productId === null) {
                    continue;
                }

                foreach ($set['locales'] as $locale => $fields) {
                    DB::table('product_translations')->where('product_id', $productId)->where('locale', $locale)->update([
                        'tagline' => $fields['tagline'], 'short_description' => $fields['short_description'], 'description' => $fields['description'],
                    ]);
                    $this->seo(['product_id' => $productId, 'locale' => $locale], $fields);
                }

                DB::table('products')->where('id', $productId)->update(['updated_at' => now()]);
            }

            $categoryId = $this->ownerOf('category_id', (string) $data['category']['slugs']['tr']);

            if ($categoryId !== null) {
                foreach ($data['category']['locales'] as $locale => $fields) {
                    DB::table('seo_metadata')->where('category_id', $categoryId)->where('locale', $locale)
                        ->update(['faq' => json_encode($fields['faq'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()]);
                }
            }
        });
    }

    public function down(): void {}

    private function ownerOf(string $column, string $turkishSlug): ?int
    {
        $id = DB::table('slugs')->where('locale', 'tr')->where('slug', $turkishSlug)->value($column);

        return $id === null ? null : (int) $id;
    }

    /**
     * @param  array{product_id: int, locale: string}  $owner
     * @param  array<string, mixed>  $fields
     */
    private function seo(array $owner, array $fields): void
    {
        $values = ['meta_title' => $fields['meta_title'], 'meta_description' => $fields['meta_description'], 'faq' => json_encode($fields['faq'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()];

        if (DB::table('seo_metadata')->where($owner)->exists()) {
            DB::table('seo_metadata')->where($owner)->update($values);
        } else {
            DB::table('seo_metadata')->insert($owner + $values + ['created_at' => now()]);
        }
    }
};
