<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Exceptions\Identity\OtpThrottledException;
use App\Models\User;
use App\Services\Identity\EmailVerification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends the e-mail verification code and link in the background (S3-01-019): registering answers at once whether the address is new
 * or already a member's, so the time it takes no longer shows which one it was (MUS-60).
 */
final class SendEmailVerificationCode implements ShouldQueue
{
    use Queueable;

    public int $timeout = 45;

    /** Asking again is a button away; a retry storm helps nobody. */
    public int $tries = 1;

    public function __construct(public readonly int $userId)
    {
        $this->onQueue(QueueName::Notifications->value);
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(EmailVerification $verification): void
    {
        $user = User::query()->find($this->userId);

        if (! $user instanceof User || $user->hasVerifiedEmail()) {
            return;
        }

        try {
            $verification->send($user);
        } catch (OtpThrottledException) {
            // Asking again is limited; the member can wait and use "send again".
        }
    }
}
