<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $cart_id
 * @property string|null $parent_line_hash
 * @property int $product_id
 * @property int $variant_id
 * @property array<string, mixed> $configuration
 * @property int $configuration_version
 * @property string $configuration_hash
 * @property int|null $width_mm
 * @property int|null $height_mm
 * @property int $quantity
 * @property int|null $quoted_unit_price_minor
 * @property int|null $quoted_price_version
 * @property int|null $quoted_entered_unit_minor
 * @property array<string, mixed>|null $quoted_snapshot
 * @property int|null $offer_id
 * @property array<string, mixed>|null $price_breakdown_snapshot
 * @property int|null $fx_rate_id
 * @property int|null $pricing_policy_version
 * @property int|null $previous_unit_price_minor
 * @property string|null $room_label
 */
#[Fillable(['room_label', 'cart_id', 'product_id', 'variant_id', 'configuration', 'configuration_version', 'configuration_hash', 'parent_line_hash', 'width_mm', 'height_mm', 'quantity', 'quoted_unit_price_minor', 'quoted_price_version', 'quoted_entered_unit_minor', 'quoted_snapshot', 'offer_id', 'price_breakdown_snapshot', 'fx_rate_id', 'pricing_policy_version', 'previous_unit_price_minor'])]
final class CartItem extends Model
{
    protected function casts(): array
    {
        return ['configuration' => 'array', 'price_breakdown_snapshot' => 'array', 'quoted_snapshot' => 'array'];
    }

    public static function inCart(int $itemId, int $cartId): ?self
    {
        return self::query()->whereKey($itemId)->where('cart_id', $cartId)->first();
    }

    /**
     * A product's own line (not a service hanging on one) of a cart, named by its configuration.
     */
    public static function findMainLine(int $cartId, int $productId, string $configurationHash): ?self
    {
        return self::query()->where('cart_id', $cartId)->where('product_id', $productId)->whereNull('parent_line_hash')->where('configuration_hash', $configurationHash)->first();
    }

    /**
     * Whether a line of the given product hangs on this line.
     */
    public function hasAttachedProduct(int $productId): bool
    {
        return self::query()->where('cart_id', $this->cart_id)->where('parent_line_hash', $this->configuration_hash)->where('product_id', $productId)->exists();
    }
}
