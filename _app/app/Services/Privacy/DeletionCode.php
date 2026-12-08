<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Enums\OtpResult;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Identity\OtpService;
use App\Services\Messaging\OtpDelivery;

/**
 * Re-verification for deleting an account without a password (ADR 0150): a member who has no password of their own (a B2B
 * account created from a dealer application) or has forgotten it proves control of the account's e-mail address with a one-time
 * code instead. The code is bound to the account and consumed by the check; the password path stays the first choice.
 */
final readonly class DeletionCode
{
    public const string PURPOSE = 'account_deletion';

    public function __construct(private OtpDelivery $delivery, private OtpService $otp) {}

    /**
     * @throws OtpThrottledException
     * @throws OtpDeliveryException
     */
    public function send(User $user): void
    {
        $this->delivery->send(self::PURPOSE, 'email', $this->recipient($user), $user->preferred_locale ?? app()->getLocale(), $user->id);
    }

    public function verify(User $user, string $code): bool
    {
        return $this->otp->verify(self::PURPOSE, 'email', $this->recipient($user), $code) === OtpResult::Verified;
    }

    private function recipient(User $user): string
    {
        return EmailKey::of((string) $user->email);
    }
}
