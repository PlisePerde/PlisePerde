<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Catalog\ProductPublicationRule;
use App\Services\Catalog\ProductReadiness;

/**
 * One product to published or draft outside the product form, judged by the same conditions the form applies (KAT-05).
 * An archived product is left alone: leaving the archive is its own step.
 */
final readonly class ChangeProductStatus
{
    public function __construct(private ProductReadiness $readiness, private ProductPublicationRule $rules, private AuditLogger $audit) {}

    /**
     * @return list<string>|null the reasons it was refused, empty when changed; null when there was nothing to change
     */
    public function handle(Product $product, PublicationStatus $target, User $actor): ?array
    {
        if ($product->status === PublicationStatus::Archived || $product->status === $target) {
            return null;
        }

        $reasons = $target === PublicationStatus::Published
            ? $this->readiness->of($product)
            : ($this->rules->lacksPriceTable($target, $product->pricing_strategy, $product) ? [(string) __('product_form.matrix_required')] : []);

        if ($reasons !== []) {
            return $reasons;
        }

        $product->forceFill(['status' => $target, 'published_at' => $target === PublicationStatus::Published ? ($product->published_at ?? now()) : $product->published_at])->save();
        $this->audit->record('catalog', 'product_status_changed', 'Product status changed in bulk', ['product' => $product->public_id, 'to' => $target->value], $product, $actor);

        return [];
    }
}
