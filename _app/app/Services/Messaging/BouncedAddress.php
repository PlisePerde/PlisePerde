<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\Identity\EmailKey;
use Illuminate\Support\Facades\DB;

/**
 * Whether mail to an address bounced for good, so nothing at all can reach it until it is changed (BLD-34).
 */
final readonly class BouncedAddress
{
    public function isBounced(?string $email): bool
    {
        return $email !== null && $email !== ''
            && DB::table('suppression_list')->where('channel', 'email')->where('address_key', EmailKey::of($email))->where('reason', 'hard_bounce')->exists();
    }
}
