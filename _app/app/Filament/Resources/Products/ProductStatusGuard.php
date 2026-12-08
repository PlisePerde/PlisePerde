<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products;

use App\Data\Catalog\PublicationCandidate;
use App\Data\Catalog\PublicationFailure;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Catalog\ProductPublicationRule;
use App\Services\Catalog\Publication\ProductPublicationCheck;
use App\Services\Localization\Locales;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;

/**
 * Why the product form may not take a status: the publication conditions judged on the values about to be saved (KAT-05) and
 * the way out of the archive, which needs the restore permission and goes to draft only (catalog.md §2.2 diagram).
 */
final readonly class ProductStatusGuard
{
    public function __construct(private ProductPublicationCheck $check, private ProductPublicationRule $matrixRule, private Locales $locales) {}

    /**
     * @return list<string>
     */
    public function refusals(mixed $status, Get $get, ?Product $record): array
    {
        $status = $status instanceof PublicationStatus ? $status : PublicationStatus::tryFrom((string) $status);

        if ($record?->status === PublicationStatus::Archived && $status !== PublicationStatus::Archived) {
            if (Auth::user()?->can('restore', $record) !== true) {
                return [(string) __('product_publication.restore_forbidden')];
            }

            return $status === PublicationStatus::Draft ? [] : [(string) __('product_publication.restore_to_draft_only')];
        }

        // The database refuses a matrix product outside draft without a price table (ck_products_matrix), archived ones included.
        if ($status !== PublicationStatus::Published && $this->matrixRule->lacksPriceTable($status, $get('pricing_strategy'), $record)) {
            return [(string) __('product_form.matrix_required')];
        }

        if ($status !== PublicationStatus::Published) {
            return [];
        }

        $failures = $this->check->failures($this->candidate($get, $record));
        $messages = array_map(static fn (PublicationFailure $failure): string => $failure->message(), $failures);

        // FYT-19: every table the product prices from reaches the largest size about to be saved.
        if ($this->matrixRule->leavesSizesUnpriced($status, $get('pricing_strategy'), $record, $get('max_width_mm'), $get('max_height_mm'))) {
            $messages[] = (string) __('price_table_import.problems.does_not_cover');
        }

        // URT-01, URT-03, STK-02: a stock-tracked product needs its recipe, material mappings and variant materials.
        $gap = $this->matrixRule->productionGap($status, $get('type') ?? $record?->type, (bool) $get('has_stock_tracking'), $record);

        if ($gap !== null) {
            $messages[] = (string) __('product_form.'.$gap);
        }

        // The form shows one message per field, so all conditions go into it; the readiness box lists them line by line.
        return $messages === [] ? [] : [implode(' ', $messages)];
    }

    private function candidate(Get $get, ?Product $record): PublicationCandidate
    {
        $locale = $this->locales->default()->code;
        $product = $record instanceof Product ? clone $record : new Product;
        $product->forceFill(array_filter([
            'type' => $record?->published_at !== null ? $record->type : $get('type'),
            'pricing_strategy' => $get('pricing_strategy'),
        ], static fn (mixed $value): bool => $value !== null && $value !== ''));
        $product->forceFill([
            'is_fixed_price_exception' => (bool) $get('is_fixed_price_exception'),
            'has_stock_tracking' => (bool) $get('has_stock_tracking'),
        ]);

        foreach (['default_width_mm', 'default_height_mm', 'min_width_mm', 'max_width_mm', 'min_height_mm', 'max_height_mm', 'min_billable_area_mm2'] as $column) {
            $value = $get($column);
            $product->setAttribute($column, is_numeric($value) ? (int) $value : null);
        }

        $primary = $get('primary_category_id');

        return new PublicationCandidate(
            $product,
            $this->text($get('translations.'.$locale.'.name')),
            $this->text($get('translations.'.$locale.'.slug')),
            $this->text($get('translations.'.$locale.'.description')),
            array_values(array_map(intval(...), (array) $get('category_ids'))),
            is_numeric($primary) ? (int) $primary : null,
            count((array) $get(Product::GALLERY_COLLECTION)),
        );
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
