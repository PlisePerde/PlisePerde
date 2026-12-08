<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Data\Pricing\PriceRequest;
use App\Exceptions\Cart\SampleOrderException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\FabricSamples;
use App\Services\Pricing\ConfigurationValidator;
use Illuminate\Support\Facades\DB;

/**
 * Puts one sample of a fabric into the cart; the line is priced by the server like every other line.
 */
final readonly class AddFabricSample
{
    public function __construct(private FabricSamples $samples, private ConfigurationValidator $validator, private CartService $carts) {}

    /**
     * @throws SampleOrderException
     */
    public function handle(Cart $cart, ?int $fabricOptionId, ?User $actor = null, ?string $guestToken = null): CartItem
    {
        $variant = $fabricOptionId === null ? null : $this->samples->variantForFabric($fabricOptionId);

        if (! $variant instanceof ProductVariant) {
            throw new SampleOrderException(SampleOrderException::UNKNOWN_FABRIC);
        }

        // The cart row is locked so that two simultaneous requests cannot both pass the sample limit check.
        return DB::transaction(function () use ($cart, $variant, $actor, $guestToken): CartItem {
            Cart::query()->whereKey($cart->id)->lockForUpdate()->first();
            $this->samples->assertCanAdd($cart, $variant);

            try {
                $configuration = $this->validator->validate(new PriceRequest($variant->product_id, $variant->id, null, null, [], 1));
            } catch (InvalidConfigurationException) {
                throw new SampleOrderException(SampleOrderException::UNKNOWN_FABRIC);
            }

            return $this->carts->add($cart, $configuration, $actor, $guestToken);
        });
    }
}
