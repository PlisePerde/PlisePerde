<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Models\User;
use App\Services\Identity\PasswordResetLinks;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Finds the account of a typed identifier and mails its reset link in the background (SEC-13, MUS-65): the request page does the same
 * work for every identifier, so neither its answer nor its timing tells whether an account exists. The identifier is encrypted in the queue.
 */
final class SendPasswordResetLink implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public readonly string $identifier, public readonly string $phoneCountry)
    {
        $this->onQueue(QueueName::Notifications->value);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(PasswordResetLinks $links): void
    {
        $user = $links->accountOf($this->identifier, $this->phoneCountry);

        if ($user instanceof User) {
            $links->send($user);
        }
    }
}
