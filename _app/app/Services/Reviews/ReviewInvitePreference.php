<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Services\Identity\EmailKey;
use App\Services\Messaging\Unsubscribe;
use Illuminate\Support\Facades\DB;

/**
 * Whether a buyer still wants review invitations (YRM-37). Every invitation carries a one-click opt-out that blocks the
 * address on its own list, so order and appointment messages keep arriving (IYS-02).
 */
final readonly class ReviewInvitePreference
{
    public const string CHANNEL = 'review_invite';

    public function __construct(private Unsubscribe $unsubscribe) {}

    public function allows(string $email): bool
    {
        return ! DB::table('suppression_list')->where('channel', self::CHANNEL)->where('address_key', EmailKey::of($email))->exists();
    }

    /**
     * @return string signed address of the opt-out page
     */
    public function optOutUrl(string $email, string $locale): string
    {
        return $this->unsubscribe->url(self::CHANNEL, EmailKey::of($email), $locale);
    }
}
