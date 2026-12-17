<?php

declare(strict_types=1);

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\Cache\CacheVersions;
use App\Services\Localization\TurkishText;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\RedirectManager;
use App\Services\Routing\SlugRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The fabric sample becomes five sample sets in the category "Ücretsiz Numune Kumaşlar" (user decision 17.12.2026, ADR-0832):
 *
 * - the category is created, kept out of the menus, and the old sample product's address in every language leads to it (301);
 * - the old sample product (its reviews, question and order stay with it) becomes "Sade Plise Perde Numune Kumaş Seti";
 * - Blackout, Honeycomb, Düet and Tül sets are created, and every fabric variant moves to the set of its series: the series is
 *   the primary category of the colour product the fabric was made from (its value key is that product's Turkish address);
 * - the Düet fabrics lose the "sheer" light label their products never carried;
 * - the sample service page gets its new text.
 *
 * Texts live in `database/seeders/data/fabric-samples/sample-sets.json`. A shop without a sample product is left alone.
 */
return new class extends Migration
{
    /** @var array<int|string, string> Turkish address of a series category => set key */
    private const array SERIES = [
        'duz-plise-perde' => 'sade',
        'blackout-plise-perde' => 'blackout',
        'honeycomb-plise-perde' => 'honeycomb',
        'duet-plise-perde' => 'duet',
        'tul-plise-perde' => 'tul',
    ];

    public function up(): void
    {
        $original = Product::query()->where('type', ProductType::FabricSample)->orderBy('id')->first();

        if (! $original instanceof Product) {
            return;
        }

        /** @var array{category: array<string, mixed>, sets: list<array<string, mixed>>, service_page: array<string, mixed>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/fabric-samples/sample-sets.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($original, $data): void {
            $oldPaths = $this->pathsOf($original);
            $category = $this->category($data['category']);
            $sets = [];

            foreach ($data['sets'] as $index => $set) {
                $product = $set['key'] === 'sade' ? $original : $this->newSet($original, (string) $set['slugs']['tr']);
                $this->describe($product, $set);
                $this->attach($product, $category, $index);
                $sets[(string) $set['key']] = $product;
            }

            $this->moveFabrics($original, $sets);
            // Only an address the plain set gave up leads to the category; a repeat finds none and leaves the set's own alone.
            $this->leadOldAddresses(array_diff_assoc($oldPaths, $this->pathsOf($original)), $category);
            $this->rewriteServicePage($data['service_page']);
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}

    /**
     * @return array<string, string> locale => the path the product has now
     */
    private function pathsOf(Product $product): array
    {
        $urls = app(ContentUrl::class);

        return DB::table('slugs')->where('product_id', $product->id)->pluck('slug', 'locale')
            ->map(static fn (string $slug, string $locale): string => $urls->path($slug, $locale))->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function category(array $data): Category
    {
        $slugs = app(SlugRegistry::class);
        $existing = $slugs->find('tr', (string) $data['slugs']['tr'])?->category_id;
        $category = $existing === null
            ? Category::query()->create(['status' => PublicationStatus::Published, 'sort_order' => (int) Category::query()->max('sort_order') + 1, 'show_in_menus' => false])
            : Category::query()->whereKey($existing)->firstOrFail();

        foreach ($data['locales'] as $locale => $fields) {
            $category->setTranslation($locale, ['name' => $fields['name'], 'description' => $fields['description'], 'lower_text' => $fields['lower_text'], 'is_ready' => true]);
            $slugs->assign($category, $locale, $fields['name'], (string) $data['slugs'][$locale]);
            $this->seo(['category_id' => $category->id, 'locale' => $locale], $fields);
        }

        return $category;
    }

    private function newSet(Product $original, string $turkishSlug): Product
    {
        $existing = app(SlugRegistry::class)->find('tr', $turkishSlug)?->product_id;

        if ($existing !== null) {
            return Product::query()->whereKey($existing)->firstOrFail();
        }

        // A set is published exactly when the old sample product was: a fresh shop keeps it a draft until the envelope is set.
        $copy = Product::query()->create([
            'type' => ProductType::FabricSample, 'pricing_strategy' => $original->pricing_strategy, 'status' => $original->status,
            'tax_class_id' => $original->tax_class_id, 'has_stock_tracking' => false, 'price_version' => 1,
        ]);
        $copy->forceFill(['published_at' => $original->status === PublicationStatus::Published ? now() : null])->save();

        return $copy;
    }

    /**
     * @param  array<string, mixed>  $set
     */
    private function describe(Product $product, array $set): void
    {
        $slugs = app(SlugRegistry::class);
        $text = app(TurkishText::class);

        foreach ($set['locales'] as $locale => $fields) {
            $product->setTranslation($locale, [
                'name' => $fields['name'], 'name_folded' => $text->fold($fields['name'], $locale), 'tagline' => $fields['tagline'],
                'short_description' => $fields['short_description'], 'description' => $fields['description'], 'is_ready' => true,
            ]);
            $slugs->assign($product, $locale, $fields['name'], (string) $set['slugs'][$locale]);
            $this->seo(['product_id' => $product->id, 'locale' => $locale], $fields);
            DB::table('product_tags')->where('product_id', $product->id)->where('locale', $locale)->delete();
            DB::table('product_tags')->insert(array_map(static fn (string $tag): array => ['product_id' => $product->id, 'tag' => $tag, 'locale' => $locale], $fields['tags']));
        }
    }

    /**
     * @param  array<string, mixed>  $owner  the owner column and the locale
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

    private function attach(Product $product, Category $category, int $order): void
    {
        DB::table('category_product')->where('product_id', $product->id)->where('is_primary', true)->where('category_id', '!=', $category->id)->update(['is_primary' => false, 'primary_key' => null]);
        DB::table('category_product')->updateOrInsert(['category_id' => $category->id, 'product_id' => $product->id], ['sort_order' => $order, 'is_primary' => true, 'primary_key' => 'primary:'.$product->id]);
    }

    /**
     * Every fabric variant goes to the set of its series; the cart lines of a moved variant follow it. Orders keep what they bought.
     *
     * @param  array<string, Product>  $sets
     */
    private function moveFabrics(Product $original, array $sets): void
    {
        $seriesOf = [];

        foreach (self::SERIES as $categorySlug => $key) {
            $categoryId = DB::table('slugs')->where('locale', 'tr')->where('slug', $categorySlug)->value('category_id');
            $seriesOf += $categoryId === null ? [] : [(int) $categoryId => $key];
        }

        $variants = DB::table('product_variants as v')->join('options as o', 'o.id', '=', 'v.fabric_option_id')
            ->whereIn('v.product_id', array_map(static fn (Product $set): int => $set->id, $sets) + [$original->id])
            ->get(['v.id', 'v.product_id', 'v.fabric_option_id', 'o.value_key']);

        foreach ($variants as $variant) {
            $source = DB::table('slugs')->where('locale', 'tr')->where('slug', str_replace('_', '-', (string) $variant->value_key))->value('product_id');
            $categoryId = $source === null ? null : DB::table('category_product')->where('product_id', $source)->where('is_primary', true)->value('category_id');
            $set = $sets[$seriesOf[(int) $categoryId] ?? ''] ?? null;

            if (! $set instanceof Product || $set->id === (int) $variant->product_id) {
                continue;
            }

            DB::table('product_variants')->where('id', $variant->id)->update(['product_id' => $set->id, 'updated_at' => now()]);
            DB::table('cart_items')->where('variant_id', $variant->id)->update(['product_id' => $set->id]);

            if ($set === ($sets['duet'] ?? null)) {
                DB::table('options')->where('id', $variant->fabric_option_id)->update(['light_transmission_key' => null, 'updated_at' => now()]);
            }
        }
    }

    /**
     * @param  array<string, string>  $oldPaths
     */
    private function leadOldAddresses(array $oldPaths, Category $category): void
    {
        $urls = app(ContentUrl::class);
        $redirects = app(RedirectManager::class);

        foreach ($oldPaths as $locale => $path) {
            $slug = DB::table('slugs')->where('category_id', $category->id)->where('locale', $locale)->value('slug');

            if (is_string($slug)) {
                $redirects->create($path, $urls->path($slug, $locale), 'manual');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function rewriteServicePage(array $data): void
    {
        $pageId = DB::table('service_offerings')->where('offering_key', 'sample')->value('page_id');

        if ($pageId === null || ! Page::query()->whereKey($pageId)->exists()) {
            return;
        }

        foreach ($data['locales'] as $locale => $fields) {
            DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->update([
                'title' => $fields['title'], 'summary' => $fields['summary'],
                'content_blocks' => json_encode(['v' => 1, 'blocks' => $fields['blocks']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now(),
            ]);
            $this->seo(['page_id' => (int) $pageId, 'locale' => $locale], $fields);
        }
    }
};
