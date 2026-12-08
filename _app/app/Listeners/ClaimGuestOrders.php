<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Services\Identity\EmailKey;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;

/**
 * When a member's address is verified, the guest orders placed with that address become theirs (MUS-18). Verification is the
 * proof that the address is theirs, and the order the account was opened from is among them: nothing is attached before it (ADR 0160).
 */
final class ClaimGuestOrders
{
    public function handle(Verified $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $key = EmailKey::of((string) $user->email);
        // `email_key` is the indexed canonical form of the contact address; the loop below keeps exactly the EmailKey matches.
        $contacts = DB::table('orders as o')->join('order_contacts as c', 'c.order_id', '=', 'o.id')->whereNull('o.user_id')
            ->where('c.email_key', $key)
            ->get(['o.id', 'c.email']);

        foreach ($contacts as $contact) {
            if (EmailKey::of((string) $contact->email) === $key) {
                DB::table('orders')->where('id', $contact->id)->whereNull('user_id')->update(['user_id' => $user->id]);
            }
        }
    }
}
