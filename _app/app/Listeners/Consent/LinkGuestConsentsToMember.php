<?php

declare(strict_types=1);

namespace App\Listeners\Consent;

use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneNormalizer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;

/**
 * When a member's address is verified, the permission events a guest left under that address (and under the member's verified
 * phone number) are tied to the member (LEG-01-3052, docs/08-legal/iys.md). The rows stay append-only: only the empty owner is
 * filled, so the recipient key keeps deciding the current state.
 */
final readonly class LinkGuestConsentsToMember
{
    public function __construct(private PhoneNormalizer $phones) {}

    public function handle(Verified $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $this->link($user, 'email', EmailKey::of((string) $user->email));

        if ($user->phone_verified_at !== null && $user->phone !== null) {
            $phone = $this->phones->toE164((string) $user->phone);

            foreach (['sms', 'whatsapp'] as $channel) {
                $this->link($user, $channel, $phone);
            }
        }
    }

    private function link(User $user, string $channel, ?string $recipientKey): void
    {
        if ($recipientKey === null) {
            return;
        }

        DB::table('consents')->whereNull('user_id')->where('channel', $channel)->where('recipient_key', $recipientKey)->update(['user_id' => $user->id]);
    }
}
