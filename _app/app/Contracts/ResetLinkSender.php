<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

/**
 * Mails an account the single-use link that sets a new password.
 */
interface ResetLinkSender
{
    /**
     * @return bool whether the broker accepted the request (it refuses a second link within its own cool-down)
     */
    public function send(User $user): bool;
}
