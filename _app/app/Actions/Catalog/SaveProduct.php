<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPackaging;
use App\Services\Catalog\Colours\ColourAssignments;
use App\Services\Catalog\PrimaryCategory;
use App\Services\Catalog\ProductTags;
use App\Services\Localization\TranslationWriter;
use Illuminate\Support\Facades\DB;

/**
 * Everything the product form stores outside the product row: language texts and slugs, categories with the primary one,
 * packaging and tags. The panel pages read the submitted values with ProductFormState and run this inside their transaction
 * (RP-001, RP-041), so import or API code can reuse the same rules.
 */
final readonly class SaveProduct
{
    /** @var list<string> */
    public const array TRANSLATED_FIELDS = ['name', 'short_name', 'tagline', 'short_description', 'description', 'safety_warning', 'limitations', 'material'];

    /** @var array<string, string> */
    public const array FOLDED_FIELDS = ['name' => 'name_folded'];

    public function __construct(private TranslationWriter $translations, private ProductTags $tags, private PrimaryCategory $primaryCategory, private ColourAssignments $colours) {}

    /**
     * @param  array{translations: array<string, array<string, mixed>>, category_ids: list<int>, primary_category_id: ?int, packaging: ?array<string, int>, tags: list<string>|array<string, list<string>>, colour_ids?: list<int>, colour_series_id?: ?int}  $input
     */
    public function handle(Product $product, array $input): void
    {
        $this->translations->write($product, $input['translations'], self::TRANSLATED_FIELDS, self::FOLDED_FIELDS, true);
        $this->syncCategories($product, $input['category_ids'], $input['primary_category_id']);
        $this->savePackaging($product, $input['packaging']);
        $this->tags->syncAll($product->id, $input['tags']);

        // Callers that do not carry colours (imports, older code) leave them as they are.
        if (array_key_exists('colour_ids', $input)) {
            $this->colours->ofProduct($product, $input['colour_ids']);
        }

        if (array_key_exists('colour_series_id', $input)) {
            $this->colours->toSeries($product, $input['colour_series_id']);
        }
    }

    /**
     * @param  list<int>  $categoryIds
     */
    private function syncCategories(Product $product, array $categoryIds, ?int $primaryId): void
    {
        $ids = $categoryIds;

        if ($primaryId !== null && ! in_array($primaryId, $ids, true)) {
            $ids[] = $primaryId;
        }

        $current = $product->categories()->get()->map(static fn (Category $category): int => $category->id)->all();

        $product->categories()->detach(array_diff($current, $ids));
        // A newly linked product goes to the end of that category; the order of the others stays as the admin set it.
        foreach (array_diff($ids, $current) as $categoryId) {
            $product->categories()->attach($categoryId, ['sort_order' => (int) DB::table('category_product')->where('category_id', $categoryId)->max('sort_order') + 1]);
        }

        if ($primaryId === null) {
            return;
        }

        $primary = Category::query()->whereKey($primaryId)->first();

        if ($primary instanceof Category) {
            $this->primaryCategory->assign($product, $primary);
        }
    }

    /**
     * @param  array<string, int>|null  $packaging
     */
    private function savePackaging(Product $product, ?array $packaging): void
    {
        if ($packaging === null || ! $product->type->requiresDimensions()) {
            return;
        }

        ProductPackaging::query()->updateOrCreate(['product_id' => $product->id], $packaging);
    }
}
