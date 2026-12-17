<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\LightTransmission;
use App\Enums\PricingStrategy;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Localization\TurkishText;
use App\Services\Routing\SlugRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The fabric samples (owner's decision, 15.12.2026): one free sample for every published colour product of the fabric categories.
 * Each product becomes a fabric of the "fabric" option group carrying its name in every language, its colour and the light the
 * category lets through, and a variant of the product "Kumaş Numunesi" points at it. The sample product stays a draft: it is published
 * once the sample envelope's carrier and fee are set, because a cart holding a sample cannot be shipped without them. A fabric that
 * already exists and a sample product that already has its address are left alone, so a repeat only adds what is new. M559 then
 * splits the sample product into one set per series (ADR-0832); the Düet fabrics carry no light label, as their products carry none.
 */
final class FabricSampleCatalogSeeder extends Seeder
{
    /** @var array<string, LightTransmission|null> Turkish address of a fabric category => the light its fabric lets through, in sample order */
    private const array CATEGORIES = [
        'duz-plise-perde' => null,
        'blackout-plise-perde' => LightTransmission::Blackout,
        'honeycomb-plise-perde' => null,
        'tul-plise-perde' => LightTransmission::Sheer,
        'duet-plise-perde' => null,
    ];

    /** Longest value key a fabric option accepts. */
    private const int VALUE_KEY_MAX = 64;

    public function run(): void
    {
        $group = OptionGroup::query()->where('code_key', OptionGroup::FABRIC_CODE)->first();

        if (! $group instanceof OptionGroup) {
            return;
        }

        /** @var array{sku_prefix: string, locales: array<string, array{name: string, tagline: string, short_description: string, description: string, meta_title: string, meta_description: string}>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/fabric-samples/sample-product.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($group, $data): void {
            $fabrics = $this->fabrics($group);

            if ($fabrics === []) {
                return;
            }

            $product = $this->sampleProduct($data);

            foreach ($fabrics as $optionId) {
                if (! ProductVariant::query()->where('product_id', $product->id)->where('fabric_option_id', $optionId)->exists()) {
                    $variant = new ProductVariant(['sku_key' => $data['sku_prefix'].$optionId, 'option_signature' => 'fabric:'.$optionId, 'fabric_option_id' => $optionId, 'base_price_minor' => 0, 'status' => VariantStatus::Active, 'sort_order' => 0]);
                    $variant->setAttribute('product_id', $product->id);
                    $variant->save();
                }
            }
        });
    }

    /**
     * One fabric option per published colour product, created when it is missing.
     *
     * @return list<int>
     */
    private function fabrics(OptionGroup $group): array
    {
        $ids = [];
        $order = (int) Option::query()->where('option_group_id', $group->id)->max('sort_order');

        foreach (self::CATEGORIES as $categorySlug => $light) {
            $categoryId = app(SlugRegistry::class)->find('tr', $categorySlug)?->category_id;

            if ($categoryId === null) {
                continue;
            }

            $products = Product::query()->where('status', PublicationStatus::Published)->where('type', ProductType::MadeToMeasure)
                ->whereIn('id', DB::table('category_product')->where('category_id', $categoryId)->where('is_primary', true)->select('product_id'))
                ->orderBy('id')->get();

            foreach ($products as $product) {
                $slug = (string) DB::table('slugs')->where('product_id', $product->id)->where('locale', 'tr')->value('slug');
                $valueKey = Str::limit(str_replace('-', '_', $slug), self::VALUE_KEY_MAX, '');
                $existing = Option::query()->where('option_group_id', $group->id)->where('value_key', $valueKey)->value('id');

                $ids[] = $existing === null ? $this->fabric($group, $product, $valueKey, $light, ++$order) : (int) $existing;
                // The fabric names the product it is sold as (ADR-0834), also when an earlier run made it before the link existed.
                Option::query()->whereKey(end($ids))->whereNull('source_product_id')->update(['source_product_id' => $product->id]);
            }
        }

        return $ids;
    }

    private function fabric(OptionGroup $group, Product $product, string $valueKey, ?LightTransmission $light, int $order): int
    {
        $colour = DB::table('product_colours')->join('colours', 'colours.id', '=', 'product_colours.colour_id')->where('product_colours.product_id', $product->id)->orderBy('product_colours.sort_order')->first(['colours.colour_hex', 'colours.family_key']);
        $option = new Option(['value_key' => $valueKey, 'source_product_id' => $product->id, 'light_transmission_key' => $light, 'colour_hex' => $colour?->colour_hex, 'colour_family_key' => $colour?->family_key, 'sort_order' => $order, 'is_active' => true]);
        $option->setAttribute('option_group_id', $group->id);
        $option->save();

        foreach (DB::table('product_translations')->where('product_id', $product->id)->get(['locale', 'name']) as $translation) {
            $option->setTranslation((string) $translation->locale, ['name' => (string) $translation->name]);
        }

        return (int) $option->id;
    }

    /**
     * @param  array{sku_prefix: string, locales: array<string, array{name: string, tagline: string, short_description: string, description: string, meta_title: string, meta_description: string}>}  $data
     */
    private function sampleProduct(array $data): Product
    {
        $slugs = app(SlugRegistry::class);
        $text = app(TurkishText::class);
        $existing = $slugs->find('tr', $text->slug($data['locales']['tr']['name']))?->product_id;

        if ($existing !== null) {
            return Product::query()->whereKey($existing)->firstOrFail();
        }

        $now = now();
        $id = DB::table('products')->insertGetId([
            'public_id' => (string) Str::ulid(), 'type' => ProductType::FabricSample->value, 'pricing_strategy' => PricingStrategy::Fixed->value,
            'status' => PublicationStatus::Draft->value, 'tax_class_id' => DB::table('tax_classes')->where('code_key', 'standard')->value('id'),
            'has_stock_tracking' => false, 'price_version' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $product = Product::query()->whereKey($id)->firstOrFail();

        foreach ($data['locales'] as $locale => $fields) {
            $product->setTranslation($locale, [
                'name' => $fields['name'],
                'name_folded' => $text->fold($fields['name'], $locale),
                'tagline' => $fields['tagline'],
                'short_description' => $fields['short_description'],
                'description' => $fields['description'],
                'is_ready' => true,
            ]);
            $slugs->assign($product, $locale, $fields['name']);
            DB::table('seo_metadata')->insert(['product_id' => $id, 'locale' => $locale, 'meta_title' => $fields['meta_title'], 'meta_description' => $fields['meta_description'], 'created_at' => $now, 'updated_at' => $now]);
        }

        return $product;
    }
}
