<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Services\ServiceLines;
use App\Settings\PricingSettings;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

/**
 * The last line a visitor removed, kept in the server session so it can be put back once, together with the services that
 * went with it (S-05). A restored line is priced again with today's prices, like a merged cart line.
 */
final readonly class CartLineUndo
{
    private const string SESSION_KEY = 'cart.removed_line';

    public function __construct(private Session $session, private CartRoot $root, private CartRepricer $repricer, private ServiceLines $serviceLines, private PricingSettings $pricingSettings) {}

    /**
     * What removing the line will take away, read while it is still there.
     *
     * @return array{cart: int, rows: list<array<string, mixed>>}
     */
    public function snapshot(Cart $cart, CartItem $item): array
    {
        $stored = DB::table('cart_items')->where('cart_id', $item->cart_id)
            ->where(static fn ($lines) => $lines->where('id', $item->id)->orWhere('parent_line_hash', $item->configuration_hash))
            ->orderBy('id')->get()->all();
        $rows = array_values(array_map(static fn (\stdClass $row): array => array_diff_key(get_object_vars($row), ['id' => true]), $stored));

        return ['cart' => $cart->id, 'rows' => $rows];
    }

    /**
     * @param  array{cart: int, rows: list<array<string, mixed>>}  $snapshot
     */
    public function remember(array $snapshot): void
    {
        $this->session->put(self::SESSION_KEY, $snapshot);
    }

    /**
     * Puts the remembered line back into the visitor's own cart; false when there is nothing to put back there.
     */
    public function restore(Cart $cart): bool
    {
        $snapshot = $this->session->pull(self::SESSION_KEY);

        if (! is_array($snapshot) || ($snapshot['cart'] ?? null) !== $cart->id) {
            return false;
        }

        $this->root->write($cart, function (Cart $root) use ($snapshot): void {
            foreach ($snapshot['rows'] as $row) {
                $existing = CartItem::query()->where('cart_id', $root->id)->where('configuration_hash', $row['configuration_hash'])->first();

                if ($existing instanceof CartItem) {
                    $existing->update(['quantity' => min($existing->quantity + (int) $row['quantity'], $this->pricingSettings->max_quantity)]);

                    continue;
                }

                DB::table('cart_items')->insert([...$row, 'cart_id' => $root->id, 'updated_at' => now()]);
            }

            $this->serviceLines->sync($root);
            $this->repricer->apply($root);
        });

        return true;
    }
}
