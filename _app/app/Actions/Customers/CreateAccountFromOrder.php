<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Enums\UserStatus;
use App\Exceptions\Customers\AccountCreationException;
use App\Models\Order;
use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneNormalizer;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * One-click account after a guest order (MUS-18, ADR-0018, ADR-0160): name, address and phone come from the order's own contact copy,
 * so the customer only chooses a password. No order is attached here: the address is only typed on the order, which does not prove it
 * is the caller's, so a stranger holding an order link could otherwise claim a victim's address and see the order. Every guest order
 * with the address (this one included) is attached when the address is verified (ClaimGuestOrders).
 */
final readonly class CreateAccountFromOrder
{
    public function __construct(private PhoneNormalizer $phones) {}

    /**
     * @throws AccountCreationException
     */
    public function handle(Order $order, string $password, string $locale): User
    {
        // Read the owner afresh: staff or a verified claim may have attached the order after the page loaded it.
        if (DB::table('orders')->where('id', $order->id)->value('user_id') !== null) {
            throw AccountCreationException::notAGuestOrder();
        }

        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();
        $email = trim((string) ($contact->email ?? ''));

        if ($contact === null || $email === '') {
            throw AccountCreationException::notAGuestOrder();
        }

        if (User::query()->where('email_key', EmailKey::of($email))->exists()) {
            throw AccountCreationException::alreadyMember();
        }

        $phone = filled($contact->phone ?? null) ? $this->phones->toE164((string) $contact->phone) : null;

        $first = trim((string) $contact->first_name);
        $last = trim((string) $contact->last_name);
        $user = new User(['name' => trim($first.' '.$last), 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'phone' => $phone, 'preferred_locale' => $locale]);
        $user->status = UserStatus::Active->value;
        $user->password = $password;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            // Two requests for the same address at once: the unique index decided, the loser is told the address is a member's.
            throw AccountCreationException::alreadyMember();
        }

        // The framework's Registered event already sends the verification message (User::sendEmailVerificationNotification).
        event(new Registered($user));

        return $user;
    }
}
