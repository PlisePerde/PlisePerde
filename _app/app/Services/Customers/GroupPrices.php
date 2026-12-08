<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\PriceMatrixStatus;
use App\Enums\PricingStrategy;
use App\Enums\ProductType;
use App\Exceptions\Customers\GroupPriceException;
use App\Models\CustomerGroup;
use App\Models\CustomerGroupPrice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the group price list (B2B-06…09): one entry per product or variant and group, in the product's own price form (a fixed
 * price or a price per square metre in kuruş, or a matrix of the product), every change audited.
 */
final readonly class GroupPrices
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  product_id, product_variant_id?, price_minor?, price_matrix_id?, valid_from?, valid_until?
     *
     * @throws GroupPriceException
     */
    public function create(CustomerGroup $group, array $data): CustomerGroupPrice
    {
        $product = Product::query()->findOrFail((int) ($data['product_id'] ?? 0));
        $variantId = isset($data['product_variant_id']) && $data['product_variant_id'] !== '' ? (int) $data['product_variant_id'] : null;
        $values = $this->values($product, $variantId, $data);
        $scopeKey = $variantId === null ? 'product:'.$product->id : 'variant:'.$variantId;

        if (DB::table('customer_group_prices')->where('customer_group_id', $group->id)->where('scope_key', $scopeKey)->exists()) {
            throw GroupPriceException::duplicate();
        }

        $price = new CustomerGroupPrice($values + ['customer_group_id' => $group->id, 'product_id' => $product->id, 'product_variant_id' => $variantId, 'scope_key' => $scopeKey, 'valid_from' => $data['valid_from'] ?? null, 'valid_until' => $data['valid_until'] ?? null]);

        try {
            $price->save();
        } catch (UniqueConstraintViolationException) {
            // Two staff saved the same entry at once: the unique index (uq_group_prices_scope) kept one.
            throw GroupPriceException::duplicate();
        }

        $this->record('price_created', $price);

        return $price;
    }

    /**
     * @param  array<string, mixed>  $data  price_minor?, price_matrix_id?, valid_from?, valid_until?
     *
     * @throws GroupPriceException
     */
    public function update(CustomerGroupPrice $price, array $data): CustomerGroupPrice
    {
        $product = Product::query()->findOrFail($price->product_id);
        $price->update($this->values($product, $price->product_variant_id, $data) + ['valid_from' => $data['valid_from'] ?? null, 'valid_until' => $data['valid_until'] ?? null]);
        $this->record('price_changed', $price);

        return $price;
    }

    public function delete(CustomerGroupPrice $price): void
    {
        $price->delete();
        $this->record('price_deleted', $price);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{price_minor: int|null, price_matrix_id: int|null}
     *
     * @throws GroupPriceException
     */
    private function values(Product $product, ?int $variantId, array $data): array
    {
        if (in_array($product->type, [ProductType::Service, ProductType::FabricSample], true)) {
            throw GroupPriceException::notPriceable();
        }

        if ($variantId !== null && ! ProductVariant::query()->whereKey($variantId)->where('product_id', $product->id)->exists()) {
            throw GroupPriceException::variantOfOtherProduct();
        }

        if ($product->pricing_strategy === PricingStrategy::Matrix) {
            $matrixId = isset($data['price_matrix_id']) ? (int) $data['price_matrix_id'] : null;

            if ($matrixId === null) {
                throw GroupPriceException::matrixRequired();
            }

            if (! DB::table('price_matrices')->where('id', $matrixId)->where('product_id', $product->id)->where('status', PriceMatrixStatus::Active->value)->exists()) {
                throw GroupPriceException::matrixOfOtherProduct();
            }

            return ['price_minor' => null, 'price_matrix_id' => $matrixId];
        }

        if (! isset($data['price_minor'])) {
            throw GroupPriceException::priceRequired();
        }

        if ((int) $data['price_minor'] <= 0) {
            throw GroupPriceException::priceNotPositive();
        }

        return ['price_minor' => (int) $data['price_minor'], 'price_matrix_id' => null];
    }

    private function record(string $event, CustomerGroupPrice $price): void
    {
        $this->audit->record('customers', $event, 'Group price '.$event, ['group_id' => $price->customer_group_id, 'scope_key' => $price->scope_key, 'price_minor' => $price->price_minor, 'price_matrix_id' => $price->price_matrix_id], $price);
    }
}
