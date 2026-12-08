<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\OtpResult;
use App\Exceptions\Identity\OtpThrottledException;
use App\Services\Security\RateLimits;
use App\Services\Security\RequestDigest;
use App\Settings\SecuritySettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time codes (CP-11, SCR-10, SCR-11): six digits, hashed at rest, one active code per purpose, channel and
 * recipient, a limited number of sends per window and of attempts per code. Limits come from security.otp_* settings. The
 * recipient (e-mail address or number) is stored only as a keyed hash, so the table names nobody (customers-auth.md §4).
 */
final readonly class OtpService
{
    public const int CODE_LENGTH = 6;

    private const int ISSUE_LOCK_SECONDS = 10;

    public function __construct(private SecuritySettings $settings) {}

    /**
     * @return string the plain code, to be delivered by the caller; it is never stored
     *
     * @throws OtpThrottledException
     */
    public function issue(string $purpose, string $channel, string $recipientKey, ?int $userId = null, ?string $ip = null): string
    {
        // The send count and the insert must be one step per recipient: without the lock, parallel issues all read the same count.
        $recipient = $this->recipientDigest($recipientKey);

        return Cache::lock('lock:'.$this->activeKey($purpose, $channel, $recipient), self::ISSUE_LOCK_SECONDS)->block(self::ISSUE_LOCK_SECONDS, fn (): string => $this->issueLocked($purpose, $channel, $recipient, $userId, $ip));
    }

    /**
     * A second ceiling counts every recipient asked from one address, so one machine cannot flood many people (SEC-12).
     */
    private function assertAddressAllowed(?string $ip): void
    {
        if ($ip === null) {
            return;
        }

        $limit = app(RateLimits::class)->values('otp_send_ip');
        $key = 'otp-send-ip:'.app(RequestDigest::class)->ip($ip);

        if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
            throw new OtpThrottledException(max(1, RateLimiter::availableIn($key)));
        }

        RateLimiter::hit($key, $limit['decay_seconds']);
    }

    private function issueLocked(string $purpose, string $channel, string $recipientKey, ?int $userId, ?string $ip): string
    {
        $this->assertAddressAllowed($ip);

        return DB::transaction(function () use ($purpose, $channel, $recipientKey, $userId, $ip): string {
            $this->assertSendAllowed($purpose, $channel, $recipientKey);

            DB::table('otp_codes')
                ->where('active_key', $this->activeKey($purpose, $channel, $recipientKey))
                ->update(['active_key' => null, 'invalidated_at' => now()]);

            $code = str_pad((string) random_int(0, 10 ** self::CODE_LENGTH - 1), self::CODE_LENGTH, '0', STR_PAD_LEFT);

            DB::table('otp_codes')->insert([
                'purpose' => $purpose,
                'channel' => $channel,
                'recipient_key' => $recipientKey,
                'user_id' => $userId,
                'code_hash' => $this->hash($code),
                'attempt_count' => 0,
                'max_attempts' => $this->settings->otp_max_attempts,
                'active_key' => $this->activeKey($purpose, $channel, $recipientKey),
                'expires_at' => now()->addMinutes($this->settings->otp_ttl_minutes),
                'requested_ip_hash' => app(RequestDigest::class)->ip($ip),
                'created_at' => now(),
            ]);

            return $code;
        });
    }

    public function verify(string $purpose, string $channel, string $recipientKey, string $code): OtpResult
    {
        $recipientKey = $this->recipientDigest($recipientKey);

        return DB::transaction(function () use ($purpose, $channel, $recipientKey, $code): OtpResult {
            $row = DB::table('otp_codes')->where('active_key', $this->activeKey($purpose, $channel, $recipientKey))->lockForUpdate()->first();

            if ($row === null) {
                return OtpResult::NotFound;
            }

            if (now()->greaterThanOrEqualTo($row->expires_at)) {
                $this->retire((int) $row->id);

                return OtpResult::Expired;
            }

            // One conditional update claims the attempt, so concurrent guesses cannot exceed the limit.
            $claimed = DB::table('otp_codes')->where('id', $row->id)->whereNull('consumed_at')->whereColumn('attempt_count', '<', 'max_attempts')->increment('attempt_count');

            if ($claimed === 0) {
                return OtpResult::TooManyAttempts;
            }

            if (! hash_equals((string) $row->code_hash, $this->hash(trim($code)))) {
                $attempts = (int) $row->attempt_count + 1;

                if ($attempts >= (int) $row->max_attempts) {
                    $this->retire((int) $row->id);

                    return OtpResult::TooManyAttempts;
                }

                return OtpResult::Invalid;
            }

            DB::table('otp_codes')->where('id', $row->id)->update(['consumed_at' => now(), 'active_key' => null]);

            return OtpResult::Verified;
        });
    }

    /**
     * Retires a code that never reached its recipient, so it cannot be guessed later.
     */
    public function withdraw(string $purpose, string $channel, string $recipientKey): void
    {
        DB::table('otp_codes')->where('active_key', $this->activeKey($purpose, $channel, $this->recipientDigest($recipientKey)))->update(['active_key' => null, 'invalidated_at' => now()]);
    }

    public function recipientDigest(string $recipientKey): string
    {
        return hash_hmac('sha256', 'recipient:'.$recipientKey, config()->string('app.key'));
    }

    private function assertSendAllowed(string $purpose, string $channel, string $recipientKey): void
    {
        $windowStart = now()->subMinutes($this->settings->otp_send_window_minutes);

        $recent = DB::table('otp_codes')
            ->where('purpose', $purpose)->where('channel', $channel)->where('recipient_key', $recipientKey)
            ->where('created_at', '>=', $windowStart)
            ->orderBy('created_at')
            ->pluck('created_at');

        if ($recent->count() >= $this->settings->otp_max_sends) {
            $oldest = now()->parse((string) $recent->first());

            throw new OtpThrottledException(max(1, (int) now()->diffInSeconds($oldest->addMinutes($this->settings->otp_send_window_minutes), false)));
        }
    }

    private function retire(int $id): void
    {
        DB::table('otp_codes')->where('id', $id)->update(['active_key' => null, 'invalidated_at' => now()]);
    }

    private function activeKey(string $purpose, string $channel, string $recipientKey): string
    {
        return 'otp:'.$purpose.':'.$channel.':'.$recipientKey;
    }

    /**
     * The stored form of a code: only this keyed digest is ever written, never the code itself.
     */
    public function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config()->string('app.key'));
    }
}
