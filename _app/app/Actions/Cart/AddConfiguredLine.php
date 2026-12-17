<?php

declare(strict_types=1);

namespace App\Actions\Cart;

use App\Data\Pricing\ValidConfiguration;
use App\Enums\ProductType;
use App\Exceptions\Cart\SampleOrderException;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Option;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\CartStock;
use App\Services\Cart\CurrentCart;
use App\Services\Offers\OfferTracker;

/**
 * "Add to cart" of the product page, for the wizard and for ready-stock, sample and service products alike: the stock must cover the
 * whole cart, a fabric sample follows the sample rules, the server prices the line and the offer that brought the buyer is kept.
 */
final readonly class AddConfiguredLine
{
    public function __construct(private CurrentCart $carts, private CartService $service, private CartStock $stock, private AddFabricSample $samples, private OfferTracker $offers) {}

    /**
     * @param  CartItem|null  $replaced  the line an edit replaces (SHB-30); it must belong to the visitor's cart
     * @param  list<int>  $droppedServiceProductIds  services the buyer took off the edited line
     * @return array{line: CartItem, cart: Cart, token: string|null}
     *
     * @throws InsufficientStockException the stock does not cover the cart with this addition
     * @throws SampleOrderException the sample rules refuse it
     */
    public function handle(ValidConfiguration $configuration, ?CartItem $replaced = null, array $droppedServiceProductIds = []): array
    {
        if (! $this->stock->covers($this->carts->find(), $configuration, $replaced?->id)) {
            throw InsufficientStockException::forMaterial(0, $configuration->quantity);
        }

        $target = $this->carts->forWriting();
        $line = match (true) {
            $replaced instanceof CartItem => $this->service->replaceLine($target['cart'], $replaced, $configuration, $droppedServiceProductIds, $target['user'], $target['token']),
            $configuration->product->type === ProductType::FabricSample => $this->addSamples($target, $configuration),
            default => $this->service->add($target['cart'], $configuration, $target['user'], $target['token']),
        };
        $this->offers->addedToCart($target['cart'], $line, session()->driver());

        return ['line' => $line, 'cart' => $target['cart'], 'token' => $target['token']];
    }

    /**
     * Every fabric of a sample configuration joins its set's line, by the same rules as a single sample (spec 100 §8).
     *
     * @param  array{cart: Cart, user: User|null, token: string|null}  $target
     *
     * @throws SampleOrderException
     */
    private function addSamples(array $target, ValidConfiguration $configuration): CartItem
    {
        $fabrics = array_map(static fn (Option $option): int => $option->id, $configuration->options);
        $line = null;

        foreach ($fabrics === [] ? [$configuration->variant->fabric_option_id] : $fabrics as $fabricId) {
            $line = $this->samples->handle($target['cart'], $fabricId, $target['user'], $target['token']);
        }

        return $line;
    }
}
