<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Enums\CartStatus;
use App\Exceptions\Cart\CartNotOwnedException;
use App\Exceptions\Cart\CartVersionConflictException;
use App\Models\Cart;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Every change of an open cart goes through its root row (SPT-03, SCO-03): the row is locked, the change runs and the version is
 * raised with `WHERE id = ? AND status = 'active' AND version = ?`. A write that lost the race is rolled back and run again against
 * the new cart; after the last attempt the caller hears about the conflict. The database lock is the first guard and the conditional
 * update the one that still holds where a row lock does not exist (SQLite).
 */
final readonly class CartRoot
{
    private const int ATTEMPTS = 3;

    /**
     * @template T
     *
     * @param  Closure(Cart): T  $change  receives the locked, current cart row
     * @param  array<string, mixed>  $columns  root columns written together with the new version
     * @return T
     *
     * @throws CartNotOwnedException the cart is no longer open
     * @throws CartVersionConflictException every attempt lost the race
     */
    public function write(Cart $cart, Closure $change, array $columns = []): mixed
    {
        $result = null;

        for ($attempt = 1; ; $attempt++) {
            try {
                $result = DB::transaction(function () use ($cart, $change, $columns): mixed {
                    $root = Cart::query()->lockForUpdate()->findOrFail($cart->id);

                    if ($root->status !== CartStatus::Active) {
                        throw new CartNotOwnedException('The cart is no longer open.');
                    }

                    $result = $change($root);
                    $this->advance($root->id, $root->version, $columns);

                    return $result;
                });

                break;
            } catch (CartVersionConflictException $conflict) {
                if ($attempt === self::ATTEMPTS) {
                    throw $conflict;
                }
            }
        }

        $cart->refresh();

        return $result;
    }

    /**
     * @param  array<string, mixed>  $columns
     *
     * @throws CartVersionConflictException
     */
    private function advance(int $cartId, int $version, array $columns): void
    {
        $changed = DB::table('carts')->where('id', $cartId)->where('status', CartStatus::Active->value)->where('version', $version)
            ->update(['version' => $version + 1, 'updated_at' => now()] + $columns);

        if ($changed !== 1) {
            throw new CartVersionConflictException('The cart changed while it was being written.');
        }
    }
}
