<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Settings\SecuritySettings;
use Illuminate\Support\Facades\RateLimiter;

/**
 * What the code sign-in may tell a visitor after wrong codes: that the code is gone and when the next one can be asked for.
 * Both are counted for the typed identifier and the address, never for an account, so the answer is the same whether the
 * identifier belongs to someone or not. The code itself is guarded by OtpService; these counters only choose the message.
 */
final readonly class LoginCodeFeedback
{
    public function __construct(private SignInThrottleKeys $keys, private SecuritySettings $settings) {}

    /**
     * A new code was asked for: the wrong tries start over and the request counts towards the send window.
     */
    public function codeRequested(string $identifier, ?string $ip): void
    {
        RateLimiter::clear($this->wrongKey($identifier, $ip));
        RateLimiter::hit($this->sendKey($identifier, $ip), $this->settings->otp_send_window_minutes * 60);
    }

    /**
     * @return bool true when this wrong code used up the last try
     */
    public function wrongCode(string $identifier, ?string $ip): bool
    {
        return RateLimiter::hit($this->wrongKey($identifier, $ip), $this->settings->otp_ttl_minutes * 60) >= $this->settings->otp_max_attempts;
    }

    /**
     * Seconds until another code can be asked for; 0 when one can be asked for now.
     */
    public function secondsUntilNextCode(string $identifier, ?string $ip): int
    {
        $key = $this->sendKey($identifier, $ip);

        return RateLimiter::tooManyAttempts($key, $this->settings->otp_max_sends) ? RateLimiter::availableIn($key) : 0;
    }

    private function wrongKey(string $identifier, ?string $ip): string
    {
        return 'login-code-wrong:'.$this->keys->perAddress($identifier, $ip);
    }

    private function sendKey(string $identifier, ?string $ip): string
    {
        return 'login-code-sent:'.$this->keys->perAddress($identifier, $ip);
    }
}
