<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\PricingStrategy;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\PrimaryCategory;
use App\Services\Catalog\ProductTags;
use App\Services\Localization\TurkishText;
use App\Services\Routing\SlugRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The owner's products of 15.12.2026, in his order and at his prices: five day-night double pleated blinds (a fabric and a sheer on
 * separate rails) and three spare parts. Texts, search fields and tags come from `data/day-night-and-spare-parts/products.json`.
 * A day-night blind takes the size limits, packaging, options, tax class and brand of the honeycomb product the shop already sells and
 * is published without photos (owner's decision). A spare part is a ready-made product at a fixed price; it stays a draft until its
 * package sizes and weight are entered, because a cart cannot quote a shipment without them (publication condition 9). A product that
 * already has its Turkish address is left alone, so a repeat changes nothing and an editor's changes stay.
 */
final class DayNightAndSparePartProductsSeeder extends Seeder
{
    /** Columns of a product that belong to this one product alone and are never copied from the reference. */
    private const array OWN_COLUMNS = ['id', 'public_id', 'status', 'published_at', 'archived_at', 'created_at', 'updated_at', 'price_version', 'catalog_sort_key', 'curation', 'hs_code', 'origin_country_code', 'video_url', 'video_file', 'video_added_at', 'measure_video_url', 'install_video_url', 'measure_video_added_at', 'install_video_added_at'];

    /** Tables whose rows a made-to-measure product copies from the reference as they are (option groups, option values, packaging). */
    private const array COPIED = ['product_option_groups', 'product_options', 'product_packaging'];

    /** What a ready-made product does not carry from the made-to-measure reference: sizes, area pricing, production and the brand. */
    private const array READY_MADE = [
        'type' => ProductType::Standard->value, 'pricing_strategy' => PricingStrategy::Fixed->value, 'default_width_mm' => null, 'default_height_mm' => null,
        'min_width_mm' => null, 'max_width_mm' => null, 'min_height_mm' => null, 'max_height_mm' => null, 'min_billable_area_mm2' => null,
        'tolerance_mm' => null, 'has_stock_tracking' => false, 'production_lead_days' => null, 'production_lead_days_min' => null,
        'package_padding_mm' => null, 'brand' => null, 'has_cords' => false, 'has_electrics' => false,
    ];

    public function run(): void
    {
        /** @var array{reference: string, safety_warning: array<string, string>, limitations: array<string, string>, products: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/day-night-and-spare-parts/products.json')), true, flags: JSON_THROW_ON_ERROR);

        $reference = $this->reference($data['reference']);

        // A shop without the honeycomb product (a fresh install, a test database) has nothing to copy the products from.
        if ($reference === null) {
            return;
        }

        DB::transaction(function () use ($data, $reference): void {
            foreach ($data['products'] as $definition) {
                $category = $this->category((string) $definition['category']);

                if ($category instanceof Category) {
                    $this->product($definition, $data, $category, $reference);
                }
            }
        });
    }

    private function category(string $slug): ?Category
    {
        $id = app(SlugRegistry::class)->find('tr', $slug)?->category_id;

        return $id === null ? null : Category::query()->whereKey($id)->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function reference(string $slug): ?array
    {
        $id = app(SlugRegistry::class)->find('tr', $slug)?->product_id;
        $row = $id === null ? null : DB::table('products')->where('id', $id)->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $reference
     */
    private function product(array $definition, array $data, Category $category, array $reference): void
    {
        /** @var array<string, array{name: string, tagline: string, short_description: string, description: string, meta_title: string, meta_description: string, tags: list<string>}> $locales */
        $locales = $definition['locales'];
        $slugs = app(SlugRegistry::class);
        $text = app(TurkishText::class);

        if ($slugs->find('tr', $text->slug($locales['tr']['name'])) !== null) {
            return;
        }

        $readyMade = $definition['kind'] === ProductType::Standard->value;
        $now = now();
        $values = [...array_diff_key($reference, array_flip(self::OWN_COLUMNS)), ...($readyMade ? self::READY_MADE : [])];
        $status = $readyMade ? PublicationStatus::Draft : PublicationStatus::Published;
        $id = DB::table('products')->insertGetId([...$values, 'public_id' => (string) Str::ulid(), 'status' => $status->value, 'published_at' => $readyMade ? null : $now, 'price_version' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $product = Product::query()->whereKey($id)->firstOrFail();
        /** @var array<string, string> $safety */
        $safety = $definition['safety_warning'] ?? $data['safety_warning'];
        /** @var array<string, string> $limitations */
        $limitations = $definition['limitations'] ?? $data['limitations'];

        foreach ($locales as $locale => $fields) {
            $product->setTranslation($locale, [
                'name' => $fields['name'],
                'name_folded' => $text->fold($fields['name'], $locale),
                'tagline' => $fields['tagline'],
                'short_description' => $fields['short_description'],
                'description' => $fields['description'],
                'safety_warning' => $safety[$locale],
                'limitations' => $limitations[$locale],
                'is_ready' => true,
            ]);
            $slugs->assign($product, $locale, $fields['name']);
            DB::table('seo_metadata')->insert(['product_id' => $id, 'locale' => $locale, 'meta_title' => $fields['meta_title'], 'meta_description' => $fields['meta_description'], 'created_at' => $now, 'updated_at' => $now]);
        }

        app(ProductTags::class)->syncAll($id, array_map(static fn (array $fields): array => $fields['tags'], $locales));
        app(PrimaryCategory::class)->assign($product, $category);

        if (! $readyMade) {
            $this->copyFromReference((int) $reference['id'], $id);
        }

        $variant = new ProductVariant(['sku_key' => $definition['sku_key'], 'option_signature' => 'default', 'base_price_minor' => (int) $definition['price_minor'], 'status' => VariantStatus::Active, 'sort_order' => 0]);
        $variant->setAttribute('product_id', $id);
        $variant->save();
    }

    private function copyFromReference(int $referenceId, int $productId): void
    {
        foreach (self::COPIED as $table) {
            foreach (DB::table($table)->where('product_id', $referenceId)->get() as $row) {
                $values = (array) $row;
                unset($values['id']);
                DB::table($table)->insert([...$values, 'product_id' => $productId]);
            }
        }
    }
}
