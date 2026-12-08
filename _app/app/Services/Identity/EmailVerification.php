<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\OtpResult;
use App\Exceptions\Identity\OtpThrottledException;
use App\Models\User;
use App\Services\Messaging\OtpDelivery;
use App\Services\Routing\CustomerPanelPaths;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\URL;

/**
 * E-mail ownership proof (MUS-13): one message with a six-digit code and a signed link, either of which verifies the address.
 * The send limits of `security.otp_*` apply; verification fires the framework's Verified event once, so the welcome message and
 * any other follower run for the code path and the link path alike.
 */
final readonly class EmailVerification
{
    /** Route of the main language's panel; every other language's panel registers the same one under its own id. */
    public const string LINK_ROUTE = 'filament.'.CustomerPanelPaths::PANEL_ID.'.auth.email-verification.link';

    public function __construct(private OtpDelivery $delivery, private OtpService $otp, private CustomerPanelPaths $paths) {}

    /**
     * @throws OtpThrottledException
     */
    public function send(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        $this->delivery->send('email_verification', 'email', (string) $user->email_key, $user->preferred_locale ?? app()->getLocale(), $user->id, request()->ip(), $this->link($user));
    }

    /**
     * Signed, expiring link that names the member by public id (the panel's own link would put the internal id into the address).
     */
    public function link(User $user): string
    {
        return URL::temporarySignedRoute(
            // Built from the route name, so no panel context is needed (queue, console, staff sends); the member reads it in their language.
            'filament.'.$this->paths->panelId($this->paths->memberLocale($user->preferred_locale)).'.auth.email-verification.link',
            now()->addMinutes(config()->integer('security.email_verification_link_minutes')),
            ['token' => $user->public_id.'-'.sha1($user->getEmailForVerification())],
        );
    }

    public function verifyLink(User $user, string $hash): bool
    {
        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return false;
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return true;
    }

    public function verify(User $user, string $code): bool
    {
        if ($user->hasVerifiedEmail()) {
            return true;
        }

        if ($this->otp->verify('email_verification', 'email', (string) $user->email_key, trim($code)) !== OtpResult::Verified) {
            return false;
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return true;
    }
}
