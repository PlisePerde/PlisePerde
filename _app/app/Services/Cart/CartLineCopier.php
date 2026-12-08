<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Services\ServiceLines;
use App\Settings\PricingSettings;

/**
 * Copies the lines of a closed cart into an open one (SPT-39): the same configuration adds up to the line limit, services come
 * with their parent, and every copied line is priced again with the current prices.
 */
final readonly class CartLineCopier
{
    public function __construct(private CartRoot $root, private CartRepricer $repricer, private ServiceLines $serviceLines, private PricingSettings $pricingSettings) {}

    public function copy(int $sourceCartId, Cart $target): void
    {
        $this->root->write($target, function (Cart $root) use ($sourceCartId): void {
            foreach (CartItem::query()->where('cart_id', $sourceCartId)->orderBy('id')->get() as $line) {
                $existing = CartItem::query()->where('cart_id', $root->id)->where('configuration_hash', $line->configuration_hash)->first();

                if ($existing instanceof CartItem) {
                    $existing->update(['quantity' => min($existing->quantity + $line->quantity, $this->pricingSettings->max_quantity)]);

                    continue;
                }

                $copy = $line->replicate(['previous_unit_price_minor']);
                $copy->setAttribute('cart_id', $root->id);
                $copy->save();
            }

            $this->serviceLines->sync($root);
            $this->repricer->apply($root);
        });
    }
}
