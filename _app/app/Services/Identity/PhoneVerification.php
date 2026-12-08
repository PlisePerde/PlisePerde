<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\OtpResult;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Models\User;
use App\Services\Messaging\OtpDelivery;

/**
 * Phone ownership proof (CP-09, ADR-0120): a number only counts for phone sign-in once its holder has typed the code sent to it.
 * Sending and checking use the `phone_verification` purpose and the limits of `security.otp_*`.
 */
final readonly class PhoneVerification
{
    private const string CHANNEL = 'sms';

    private const string PURPOSE = 'phone_verification';

    public function __construct(private OtpDelivery $delivery, private OtpService $otp) {}

    /**
     * @throws OtpDeliveryException
     * @throws OtpThrottledException
     */
    public function send(User $user): void
    {
        if ($user->phone === null || $user->phone_verified_at !== null) {
            return;
        }

        $this->delivery->send(self::PURPOSE, self::CHANNEL, (string) $user->phone, $user->preferred_locale ?? app()->getLocale(), $user->id, request()->ip());
    }

    public function verify(User $user, string $code): bool
    {
        if ($user->phone === null) {
            return false;
        }

        if ($user->phone_verified_at !== null) {
            return true;
        }

        if ($this->otp->verify(self::PURPOSE, self::CHANNEL, (string) $user->phone, trim($code)) !== OtpResult::Verified) {
            return false;
        }

        $user->forceFill(['phone_verified_at' => now()])->save();

        return true;
    }
}
