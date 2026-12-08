<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Notifications\CustomerNotice;
use App\Models\User;

/**
 * Where a service leaves a message for a member. The panel implements it, so services do not depend on the panel library.
 */
interface CustomerInbox
{
    public function deliver(User $member, CustomerNotice $notice): void;
}
