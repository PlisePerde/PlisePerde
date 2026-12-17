<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\PriceRequest;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Pricing\ConfigurationValidator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Keeps a cart at one line per sample set after two carts were joined (spec 100 §8): the lines of the same set become the first
 * of them, a fabric stands once, and fabrics past the order's sample limit are left out, the earlier lines first. The caller prices
 * the cart again afterwards.
 */
final readonly class SampleSetLines
{
    public function __construct(private FabricSamples $samples, private ConfigurationValidator $validator, private ConfigurationHash $hashes) {}

    public function join(Cart $cart): void
    {
        $lines = CartItem::query()->where('cart_id', $cart->id)->whereNull('parent_line_hash')
            ->whereIn('variant_id', static fn ($query) => $query->select('id')->from('product_variants')->where('option_signature', FabricSamples::SET_SIGNATURE)->whereNull('fabric_option_id'))
            ->orderBy('id')->get();
        $max = $this->samples->maxPerOrder();
        $others = $this->othersThan($cart, $lines);
        $taken = $others;

        foreach ($lines->groupBy('variant_id') as $group) {
            $first = $group->first();

            if (! $first instanceof CartItem) {
                continue;
            }

            $fabrics = [];

            foreach ($group as $line) {
                foreach (FabricSamples::fabricsOf($line->configuration, null) as $fabricId) {
                    if (! in_array($fabricId, $taken, true) && ($max === null || count($taken) < $max)) {
                        $fabrics[] = $fabricId;
                        $taken[] = $fabricId;
                    }
                }
            }

            // The others leave first: the joined line may take the configuration one of them already had.
            CartItem::query()->whereKey($group->skip(1)->modelKeys())->delete();
            $this->write($first, $fabrics);
        }
    }

    /**
     * The fabrics of the cart's sample lines written in the earlier form, one fabric each: they count toward the limit first.
     *
     * @param  Collection<int, CartItem>  $setLines
     * @return list<int>
     */
    private function othersThan(Cart $cart, Collection $setLines): array
    {
        $all = $this->samples->fabricIdsIn($cart);
        $onSetLines = [];

        foreach ($setLines as $line) {
            $onSetLines = [...$onSetLines, ...FabricSamples::fabricsOf($line->configuration, null)];
        }

        return array_values(array_diff($all, $onSetLines));
    }

    /**
     * @param  list<int>  $fabrics
     */
    private function write(CartItem $line, array $fabrics): void
    {
        if ($fabrics === []) {
            $line->delete();

            return;
        }

        try {
            $configuration = $this->validator->validate(new PriceRequest($line->product_id, $line->variant_id, null, null, $fabrics, 1));
        } catch (InvalidConfigurationException) {
            // A fabric that left the set since: the line keeps what it had, and checkout names the problem as for any other line.
            return;
        }

        $line->forceFill([
            'configuration' => $this->hashes->document($configuration),
            'configuration_hash' => $this->hashes->of($configuration),
            'quantity' => 1,
        ])->save();
    }
}
