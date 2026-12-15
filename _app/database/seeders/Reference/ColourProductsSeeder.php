<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\ColourFamily;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\Category;
use App\Models\Colour;
use App\Models\ColourSeries;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\Colours\ColourAssignments;
use App\Services\Catalog\PrimaryCategory;
use App\Services\Catalog\ProductTags;
use App\Services\Localization\TurkishText;
use App\Services\Routing\SlugRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The colour products of one category in the owner's order and at his price per square metre. Texts, search fields, tags, the colour
 * series and any colour the shop does not have yet come from the data file; the size limits, packaging, options and brand are those of
 * the honeycomb product the shop already sells. A product that already has its Turkish address is left alone, so a repeat changes
 * nothing and an editor's changes stay.
 */
abstract class ColourProductsSeeder extends Seeder
{
    private const string REFERENCE_SLUG = 'beyaz-honeycomb-perde';

    /** Columns of a product that belong to this one product alone and are never copied from the reference. */
    private const array OWN_COLUMNS = ['id', 'public_id', 'status', 'published_at', 'archived_at', 'created_at', 'updated_at', 'price_version', 'catalog_sort_key', 'curation', 'hs_code', 'origin_country_code', 'video_url', 'video_file', 'video_added_at', 'measure_video_url', 'install_video_url', 'measure_video_added_at', 'install_video_added_at'];

    /** Tables whose rows are copied from the reference product as they are (option groups, option values, packaging). */
    private const array COPIED = ['product_option_groups', 'product_options', 'product_packaging'];

    /** The data file under `database/seeders/data`. */
    abstract protected function dataFile(): string;

    /** The Turkish address of the category the products belong to. */
    abstract protected function categorySlug(): string;

    /** Price of one square metre in kuruş; up to the minimum billable area it is the price of the product. */
    abstract protected function priceMinor(): int;

    public function run(): void
    {
        /** @var array{series: array{code_key: string, names: array<string, string>}, colours: array<string, array{family: string, hex: string, names: array<string, string>}>, safety_warning: array<string, string>, limitations: array<string, string>, products: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/'.$this->dataFile())), true, flags: JSON_THROW_ON_ERROR);

        $category = $this->category();
        $reference = $this->reference();

        // A shop without the category or the honeycomb product (a fresh install, a test database) has nothing to add the products to.
        if ($category === null || $reference === null) {
            return;
        }

        $series = $this->series($data['series']);

        DB::transaction(function () use ($data, $category, $reference, $series): void {
            foreach ($data['products'] as $definition) {
                $this->product($definition, $data, $category, $reference, $series);
            }
        });
    }

    private function category(): ?Category
    {
        $id = app(SlugRegistry::class)->find('tr', $this->categorySlug())?->category_id;

        return $id === null ? null : Category::query()->whereKey($id)->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function reference(): ?array
    {
        $id = app(SlugRegistry::class)->find('tr', self::REFERENCE_SLUG)?->product_id;
        $row = $id === null ? null : DB::table('products')->where('id', $id)->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * @param  array{code_key: string, names: array<string, string>}  $definition
     */
    private function series(array $definition): ColourSeries
    {
        $series = ColourSeries::query()->firstOrCreate(['code_key' => $definition['code_key']], ['is_active' => true]);

        foreach ($definition['names'] as $locale => $name) {
            if (! $series->hasTranslation($locale)) {
                $series->setTranslation($locale, ['name' => $name]);
            }
        }

        return $series;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $reference
     */
    private function product(array $definition, array $data, Category $category, array $reference, ColourSeries $series): void
    {
        /** @var array<string, array{name: string, tagline: string, short_description: string, description: string, meta_title: string, meta_description: string, tags: list<string>}> $locales */
        $locales = $definition['locales'];
        $slugs = app(SlugRegistry::class);
        $text = app(TurkishText::class);

        if ($slugs->find('tr', $text->slug($locales['tr']['name'])) !== null) {
            return;
        }

        $now = now();
        $values = array_diff_key($reference, array_flip(self::OWN_COLUMNS));
        $id = DB::table('products')->insertGetId([...$values, 'public_id' => (string) Str::ulid(), 'status' => PublicationStatus::Published->value, 'published_at' => $now, 'price_version' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $product = Product::query()->whereKey($id)->firstOrFail();

        foreach ($locales as $locale => $fields) {
            $product->setTranslation($locale, [
                'name' => $fields['name'],
                'name_folded' => $text->fold($fields['name'], $locale),
                'tagline' => $fields['tagline'],
                'short_description' => $fields['short_description'],
                'description' => $fields['description'],
                'safety_warning' => $data['safety_warning'][$locale],
                'limitations' => $data['limitations'][$locale],
                'is_ready' => true,
            ]);
            $slugs->assign($product, $locale, $fields['name']);
            DB::table('seo_metadata')->insert(['product_id' => $id, 'locale' => $locale, 'meta_title' => $fields['meta_title'], 'meta_description' => $fields['meta_description'], 'created_at' => $now, 'updated_at' => $now]);
        }

        app(ProductTags::class)->syncAll($id, array_map(static fn (array $fields): array => $fields['tags'], $locales));
        app(PrimaryCategory::class)->assign($product, $category);
        $this->copyFromReference((int) $reference['id'], $id);

        $variant = new ProductVariant(['sku_key' => $definition['sku_key'], 'option_signature' => 'default', 'base_price_minor' => $this->priceMinor(), 'status' => VariantStatus::Active, 'sort_order' => 0, 'mpn' => $definition['mpn'] ?? null]);
        $variant->setAttribute('product_id', $id);
        $variant->save();

        $colour = $this->colour((string) $definition['colour'], $data['colours']);
        $assignments = app(ColourAssignments::class);
        $assignments->ofProduct($product, [$colour->id]);
        $assignments->toSeries($product, $series->id);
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

    /**
     * A colour of the dictionary; one the shop does not have yet is created from the data file.
     *
     * @param  array<string, array{family: string, hex: string, names: array<string, string>}>  $new
     */
    private function colour(string $codeKey, array $new): Colour
    {
        $existing = Colour::query()->where('code_key', $codeKey)->first();

        if ($existing instanceof Colour) {
            return $existing;
        }

        $definition = $new[$codeKey] ?? throw new RuntimeException('Colour "'.$codeKey.'" is neither in the shop nor in the data file.');
        $colour = Colour::query()->create(['code_key' => $codeKey, 'colour_hex' => $definition['hex'], 'family_key' => ColourFamily::from($definition['family']), 'sort_order' => Colour::query()->count()]);

        foreach ($definition['names'] as $locale => $name) {
            $colour->setTranslation($locale, ['name' => $name]);
        }

        return $colour;
    }
}
