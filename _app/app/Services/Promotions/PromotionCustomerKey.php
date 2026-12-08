<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Services\Identity\EmailKey;

/**
 * What a buyer's uses of a campaign are counted under: the account, else the e-mail, else the phone (KMP-16). A keyed digest:
 * the stored value cannot be matched to a person without the application key (data-retention.md §4.3).
 */
final class PromotionCustomerKey
{
    public static function of(?int $userId, ?string $email, ?string $phone): string
    {
        $mail = EmailKey::of((string) $email);

        return hash_hmac('sha256', match (true) {
            $userId !== null => 'user:'.$userId,
            $mail !== '' => 'mail:'.$mail,
            default => 'phone:'.$phone,
        }, config()->string('app.key'));
    }
}
