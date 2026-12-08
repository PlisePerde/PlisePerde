<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Notifications\StaffNotice;
use App\Models\User;

/**
 * Where a service leaves a message for a member of staff. The panel implements it, so services do not depend on the panel library.
 */
interface StaffInbox
{
    public function deliver(User $recipient, StaffNotice $notice): void;
}
