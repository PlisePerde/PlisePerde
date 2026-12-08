<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\PublicationStatus;
use App\Exceptions\Catalog\CatalogRuleException;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Auth;

/**
 * Keeps the publication timestamps in step with the status so that every writer (panel, import, seeder) satisfies
 * ck_products_published_at and ck_products_archived_at: the first publication stamps published_at and it is never cleared
 * (the product type stays locked after it, KAT-02); archived_at exists exactly while the product is archived. A status change
 * made by a signed-in person is written to the audit log (admin-map.md ADM-14).
 */
final class ProductPublicationObserver
{
    public function saving(Product $product): void
    {
        // KAT-02: carts, order copies and reports read the type of a product that was on sale, so no writer may change it.
        if ($product->exists && $product->isDirty('type') && $product->getOriginal('published_at') !== null) {
            throw CatalogRuleException::typeLockedAfterPublication();
        }

        // SQLite cannot add the circular foreign key of products and price tables (MIG-04), so the reference is checked here on
        // both engines: a default price table must exist and belong to this product.
        if ($product->isDirty('default_price_matrix_id') && $product->default_price_matrix_id !== null
            && ! PriceMatrix::query()->whereKey($product->default_price_matrix_id)->where('product_id', $product->id)->exists()) {
            throw CatalogRuleException::unknownPriceTable((int) $product->default_price_matrix_id);
        }

        if ($product->status === PublicationStatus::Published) {
            $product->published_at ??= now();
        }

        $product->archived_at = $product->status === PublicationStatus::Archived ? ($product->archived_at ?? now()) : null;
    }

    public function updated(Product $product): void
    {
        $user = Auth::user();

        if ($user instanceof User && $product->wasChanged('status')) {
            $from = $product->getOriginal('status');

            app(AuditLogger::class)->record('catalog', 'product_status_changed', 'Product status changed', [
                'product' => $product->public_id,
                'from' => $from instanceof PublicationStatus ? $from->value : $from,
                'to' => $product->status->value,
            ], $product, $user);
        }
    }
}
