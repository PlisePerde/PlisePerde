<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\OtpResult;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Models\User;
use App\Services\Messaging\OtpDelivery;

/**
 * The e-mail code that confirms "log out my other devices" for a member who has no password of their own or has forgotten it (MUS-67).
 */
final readonly class SessionRevocationCode
{
    public const string PURPOSE = 'session_revocation';

    public function __construct(private OtpDelivery $delivery, private OtpService $otp) {}

    /**
     * @throws OtpThrottledException
     * @throws OtpDeliveryException
     */
    public function send(User $user): void
    {
        $this->delivery->send(self::PURPOSE, 'email', EmailKey::of((string) $user->email), $user->preferred_locale ?? app()->getLocale(), $user->id);
    }

    public function verify(User $user, string $code): bool
    {
        return $this->otp->verify(self::PURPOSE, 'email', EmailKey::of((string) $user->email), $code) === OtpResult::Verified;
    }
}
