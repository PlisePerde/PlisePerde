<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\OtpResult;
use App\Enums\SecurityChange;
use App\Exceptions\Identity\ContactUnavailableException;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Models\User;
use App\Services\Messaging\ConsentLedger;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\OtpDelivery;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;

/**
 * Changing the sign-in e-mail address or a proved phone number (MUS-41, MUS-72): the new value waits as pending, a one-time code goes to
 * it, and only the right code puts it in place. Until then the old address or number keeps working. A number that was never proved is no
 * way into the account, so it is simply replaced. Marketing permission never moves to the new recipient (MUS-10).
 */
final readonly class ContactChange
{
    private const string EMAIL_PURPOSE = 'email_verification';

    private const string PHONE_PURPOSE = 'phone_verification';

    public function __construct(private OtpDelivery $delivery, private OtpService $otp, private ConsentPreferences $consents, private SecurityNotices $notices) {}

    /**
     * @throws ContactUnavailableException another account already uses the address
     * @throws OtpThrottledException
     * @throws OtpDeliveryException the code could not be sent; the address stays pending and a new code can be asked for
     */
    public function requestEmail(User $user, string $email): void
    {
        $this->assertEmailFree($user, $email);
        $user->forceFill(['pending_email' => trim($email)])->save();
        $this->sendEmailCode($user);
    }

    /**
     * @throws OtpThrottledException
     * @throws OtpDeliveryException
     */
    public function sendEmailCode(User $user): void
    {
        if ($user->pending_email === null) {
            return;
        }

        $this->delivery->send(self::EMAIL_PURPOSE, 'email', EmailKey::of($user->pending_email), $user->preferred_locale ?? app()->getLocale(), $user->id, request()->ip());
    }

    /**
     * @throws ContactUnavailableException
     */
    public function confirmEmail(User $user, string $code): bool
    {
        $pending = $user->pending_email;

        if ($pending === null || $this->otp->verify(self::EMAIL_PURPOSE, 'email', EmailKey::of($pending), trim($code)) !== OtpResult::Verified) {
            return false;
        }

        $former = (string) $user->email;

        DB::transaction(function () use ($user, $pending, $former): void {
            $this->assertEmailFree($user, $pending);
            $user->forceFill(['email' => $pending, 'email_verified_at' => now(), 'pending_email' => null])->save();
            $this->withdraw($user, $former, null);
        });

        $this->notices->send($user, SecurityChange::Email, $former);
        // The new address is proved: guest orders placed with it become the member's, as after any verification (MUS-20).
        event(new Verified($user));

        return true;
    }

    /**
     * @return bool whether the new number waits for its proof (false: it replaced an unproved one at once)
     *
     * @throws ContactUnavailableException
     */
    public function requestPhone(User $user, string $e164): bool
    {
        if ($user->phone === null || $user->phone_verified_at === null) {
            $former = $user->phone;
            $user->forceFill(['phone' => $e164, 'phone_verified_at' => null, 'pending_phone' => null])->save();

            if ($former !== null && $former !== $e164) {
                $this->withdraw($user, '', $former);
            }

            return false;
        }

        $user->forceFill(['pending_phone' => $e164])->save();

        return true;
    }

    /**
     * @throws OtpThrottledException
     * @throws OtpDeliveryException
     */
    public function sendPhoneCode(User $user): void
    {
        if ($user->pending_phone === null) {
            return;
        }

        $this->delivery->send(self::PHONE_PURPOSE, 'sms', $user->pending_phone, $user->preferred_locale ?? app()->getLocale(), $user->id, request()->ip());
    }

    /**
     * @throws ContactUnavailableException
     */
    public function confirmPhone(User $user, string $code): bool
    {
        $pending = $user->pending_phone;

        if ($pending === null || $this->otp->verify(self::PHONE_PURPOSE, 'sms', $pending, trim($code)) !== OtpResult::Verified) {
            return false;
        }

        $former = $user->phone;

        DB::transaction(function () use ($user, $pending, $former): void {
            $user->forceFill(['phone' => $pending, 'phone_verified_at' => now(), 'pending_phone' => null])->save();
            $this->withdraw($user, '', $former);
        });

        $this->notices->send($user, SecurityChange::Phone);

        return true;
    }

    public function removePhone(User $user): void
    {
        $former = $user->phone;
        $proved = $user->phone_verified_at !== null;
        $user->forceFill(['phone' => null, 'phone_verified_at' => null, 'pending_phone' => null])->save();

        if ($former !== null) {
            $this->withdraw($user, '', $former);
        }

        if ($proved) {
            $this->notices->send($user, SecurityChange::Phone);
        }
    }

    public function cancelPending(User $user): void
    {
        $user->forceFill(['pending_email' => null, 'pending_phone' => null])->save();
    }

    /**
     * An address or number the member gave up may belong to someone else later: its permission ends with it and is never inherited.
     */
    private function withdraw(User $user, string $email, ?string $phone): void
    {
        $this->consents->apply($user, $user->preferred_locale ?? app()->getLocale(), $email, $phone, ['email' => false, 'sms' => false, 'whatsapp' => false], ConsentLedger::ADDRESS_RELEASED, request()->ip());
    }

    private function assertEmailFree(User $user, string $email): void
    {
        if (User::query()->where('email_key', EmailKey::of($email))->whereKeyNot($user->getKey())->exists()) {
            throw ContactUnavailableException::email();
        }
    }
}
