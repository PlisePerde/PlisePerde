<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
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
 * Puts one sample of a fabric into the cart; the line is priced by the server like every other line. The fabric joins the one
 * line of its sample set, which opens with the first fabric (spec 100 §8); a set without a set variant keeps a line per fabric.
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
        return DB::transaction(function () use ($cart, $variant, $fabricOptionId, $actor, $guestToken): CartItem {
            Cart::query()->whereKey($cart->id)->lockForUpdate()->first();
            $this->samples->assertCanAdd($cart, $fabricOptionId);
            $setVariant = $this->samples->setVariant($variant->product_id);

            if (! $setVariant instanceof ProductVariant) {
                return $this->carts->add($cart, $this->configure($variant, []), $actor, $guestToken);
            }

            $line = $this->samples->lineOfSet($cart, $setVariant);
            $fabrics = $line instanceof CartItem ? FabricSamples::fabricsOf($line->configuration, null) : [];
            $configuration = $this->configure($setVariant, [...$fabrics, $fabricOptionId]);

            return $line instanceof CartItem
                ? $this->carts->reconfigure($cart, $line, $configuration, $actor, $guestToken)
                : $this->carts->add($cart, $configuration, $actor, $guestToken);
        });
    }

    /**
     * @param  list<int>  $fabricOptionIds
     *
     * @throws SampleOrderException
     */
    private function configure(ProductVariant $variant, array $fabricOptionIds): ValidConfiguration
    {
        try {
            return $this->validator->validate(new PriceRequest($variant->product_id, $variant->id, null, null, $fabricOptionIds, 1));
        } catch (InvalidConfigurationException) {
            throw new SampleOrderException(SampleOrderException::UNKNOWN_FABRIC);
        }
    }
}
