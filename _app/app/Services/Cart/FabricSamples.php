<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Exceptions\Cart\SampleOrderException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Settings\ServiceSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The rules of ordering fabric samples (KAT-31, KAT-32): sale is switched by `services.sample_enabled`, the fee is
 * `services.sample_fee_minor` (0 = free, charged per fabric), and a cart holds at most `services.sample_max_per_order` samples,
 * each fabric once. A sample set is one cart line written on its set variant, the fabrics being the line's choices (spec 100 §8);
 * a line written on a fabric variant without choices (the earlier form) counts as that one fabric.
 */
final readonly class FabricSamples
{
    /** The option signature of the variant a sample set's cart line is written on: it has no fabric of its own. */
    public const string SET_SIGNATURE = 'set';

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
     * How many samples one order may hold; null while the shop has set no limit.
     */
    public function maxPerOrder(): ?int
    {
        return $this->settings->sample_max_per_order;
    }

    /**
     * The fabrics whose sample already stands in this cart, by their public value key, in the order they were added.
     *
     * @return list<string>
     */
    public function keysIn(?Cart $cart): array
    {
        if (! $cart instanceof Cart) {
            return [];
        }

        $ids = $this->fabricIdsIn($cart);
        $keys = Option::query()->whereIn('id', $ids)->pluck('value_key', 'id');

        return array_values(array_filter(array_map(static fn (int $id): ?string => is_string($keys->get($id)) ? $keys->get($id) : null, $ids)));
    }

    /**
     * The fabric option ids of every sample in this cart, line by line in the order the lines were made.
     *
     * @return list<int>
     */
    public function fabricIdsIn(Cart $cart): array
    {
        $ids = [];

        foreach ($this->sampleLines($cart)->orderBy('i.id')->get(['i.configuration', 'v.fabric_option_id']) as $line) {
            $ids = [...$ids, ...self::fabricsOf($line->configuration, $line->fabric_option_id === null ? null : (int) $line->fabric_option_id)];
        }

        return array_values(array_unique($ids));
    }

    /**
     * The fabrics one sample line stands for: its choices, or the fabric of its variant when it has none (the earlier form).
     *
     * @param  mixed  $configuration  the line's stored configuration (JSON text or decoded array)
     * @return list<int>
     */
    public static function fabricsOf(mixed $configuration, ?int $variantFabricId): array
    {
        $configuration = is_string($configuration) ? json_decode($configuration, true) : $configuration;
        $chosen = array_values(array_map(intval(...), is_array($configuration) ? (array) ($configuration['options'] ?? []) : []));

        return $chosen === [] && $variantFabricId !== null ? [$variantFabricId] : $chosen;
    }

    /**
     * The active variant a sample set's cart line is written on; null for a set without one, whose fabrics go in one line each.
     */
    public function setVariant(int $productId): ?ProductVariant
    {
        return ProductVariant::query()->where('product_id', $productId)->where('option_signature', self::SET_SIGNATURE)->whereNull('fabric_option_id')
            ->where('status', VariantStatus::Active->value)->first();
    }

    /**
     * The line of this sample set in the cart, written on the set variant.
     */
    public function lineOfSet(Cart $cart, ProductVariant $setVariant): ?CartItem
    {
        return CartItem::query()->where('cart_id', $cart->id)->where('variant_id', $setVariant->id)->whereNull('parent_line_hash')->orderBy('id')->first();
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
    public function assertCanAdd(Cart $cart, int $fabricOptionId): void
    {
        if (! $this->enabled()) {
            throw new SampleOrderException(SampleOrderException::DISABLED);
        }

        $inCart = $this->fabricIdsIn($cart);

        if (in_array($fabricOptionId, $inCart, true)) {
            throw new SampleOrderException(SampleOrderException::ALREADY_IN_CART);
        }

        $max = $this->settings->sample_max_per_order;

        if ($max !== null && count($inCart) >= $max) {
            throw new SampleOrderException(SampleOrderException::LIMIT_REACHED, $max);
        }
    }

    /**
     * The sample lines of a cart, joined to their variant (`i` the line, `v` the variant).
     */
    private function sampleLines(Cart $cart): Builder
    {
        return DB::table('cart_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->join('product_variants as v', 'v.id', '=', 'i.variant_id')
            ->where('i.cart_id', $cart->id)->where('p.type', ProductType::FabricSample->value);
    }
}
