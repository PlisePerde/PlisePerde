<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\CustomerGroup;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Cart\CartService;
use App\Settings\GeneralSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Puts a customer into a group or takes them out (B2B-02…04, B2B-22). A customer has one group; joining the dealer group
 * gives the dealer number once and for good (MUS-46); the change is audited and the open cart is priced again.
 */
final readonly class CustomerGroups
{
    private const int NUMBER_ATTEMPTS = 3;

    public function __construct(private AuditLogger $audit, private CartService $carts, private GeneralSettings $general) {}

    public function assign(User $user, ?CustomerGroup $group, ?User $actor): void
    {
        $previous = $user->getAttribute('customer_group_id');

        // Two dealers assigned at once can read the same highest number; the unique index refuses the second, which then reads again.
        for ($attempt = 1; ; $attempt++) {
            try {
                DB::transaction(function () use ($user, $group): void {
                    $user->forceFill(['customer_group_id' => $group?->id]);

                    if ($group instanceof CustomerGroup && $group->is_dealer_group && $user->dealer_number === null) {
                        $user->forceFill(['dealer_number' => $this->nextDealerNumber()]);
                    }

                    $user->save();
                });

                break;
            } catch (UniqueConstraintViolationException $exception) {
                $user->forceFill(['dealer_number' => null]);

                if ($attempt >= self::NUMBER_ATTEMPTS) {
                    throw $exception;
                }
            }
        }

        $this->audit->record('customers', 'group_changed', 'Customer group changed', ['from_group_id' => $previous, 'to_group_id' => $group?->id], $user, $actor);

        $cart = Cart::query()->where('user_id', $user->id)->where('status', CartStatus::Active)->first();

        if ($cart instanceof Cart) {
            $this->carts->reprice($cart);

            // B2B-22: the customer is told on the next visit to the cart or the checkout that the prices moved.
            if ($previous !== $group?->id && DB::table('cart_items')->where('cart_id', $cart->id)->exists()) {
                DB::table('carts')->where('id', $cart->id)->update(['group_changed_at' => now()]);
            }
        }
    }

    /**
     * Whether the cart still has to tell its customer that a group change priced it again; saying so is done once (B2B-22).
     */
    public function takeChangeNotice(Cart $cart): bool
    {
        return DB::table('carts')->where('id', $cart->id)->whereNotNull('group_changed_at')->update(['group_changed_at' => null]) === 1;
    }

    private function nextDealerNumber(): int
    {
        $highest = DB::table('users')->max('dealer_number');

        return $highest === null ? max(1, (int) $this->general->dealer_number_start) : (int) $highest + 1;
    }
}
