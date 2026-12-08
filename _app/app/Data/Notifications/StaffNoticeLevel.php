<?php

declare(strict_types=1);

namespace App\Data\Notifications;

enum StaffNoticeLevel: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Danger = 'danger';
}
