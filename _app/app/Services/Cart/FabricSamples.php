<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Exceptions\Cart\SampleOrderException;
use App\Models\Cart;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Settings\ServiceSettings;
use Illuminate\Support\Facades\DB;

/**
 * The rules of ordering fabric samples (KAT-31, KAT-32): sale is switched by `services.sample_enabled`, the fee is
 * `services.sample_fee_minor` (0 = free), and a cart holds at most `services.sample_max_per_order` samples, each fabric once.
 */
final readonly class FabricSamples
{
    public function __construct(private ServiceSettings $settings) {}

    public function enabled(): bool
    {
        return $this->settings->sample_enabled === true;
    }

    /**
     * The fee set in the settings; null while the shop has not decided one, so the variant's own price stands.
     */
    public function feeMinor(): ?int
    {
        return $this->settings->sample_fee_minor;
    }

    /**
     * The active fabric option with this public value key, or null.
     */
    public function fabricOptionId(string $valueKey): ?int
    {
        $id = Option::query()->whereHas('group', static fn ($group) => $group->where('code_key', OptionGroup::FABRIC_CODE))->where('value_key', $valueKey)->where('is_active', true)->value('id');

        return is_int($id) ? $id : null;
    }

    /**
     * Whether a sample button belongs next to this fabric: sale is on and a sample product exists for it.
     */
    public function isOffered(string $valueKey): bool
    {
        $optionId = $this->enabled() ? $this->fabricOptionId($valueKey) : null;

        return $optionId !== null && $this->variantForFabric($optionId) instanceof ProductVariant;
    }

    /**
     * The active variant of a published sample product that stands for this fabric.
     */
    public function variantForFabric(int $fabricOptionId): ?ProductVariant
    {
        $productIds = Product::query()->where('type', ProductType::FabricSample)->where('status', PublicationStatus::Published)->select('id');

        return ProductVariant::query()->whereIn('product_id', $productIds)->where('fabric_option_id', $fabricOptionId)->where('status', VariantStatus::Active->value)->orderBy('id')->first();
    }

    /**
     * @throws SampleOrderException
     */
    public function assertCanAdd(Cart $cart, ProductVariant $variant): void
    {
        if (! $this->enabled()) {
            throw new SampleOrderException(SampleOrderException::DISABLED);
        }

        $lines = DB::table('cart_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->join('product_variants as v', 'v.id', '=', 'i.variant_id')
            ->where('i.cart_id', $cart->id)->where('p.type', ProductType::FabricSample->value);

        if ((clone $lines)->where('v.fabric_option_id', $variant->fabric_option_id)->exists()) {
            throw new SampleOrderException(SampleOrderException::ALREADY_IN_CART);
        }

        $max = $this->settings->sample_max_per_order;

        if ($max !== null && (clone $lines)->count() >= $max) {
            throw new SampleOrderException(SampleOrderException::LIMIT_REACHED, $max);
        }
    }
}
