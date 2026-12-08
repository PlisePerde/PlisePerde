<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Messaging\NotificationTemplates;
use Illuminate\Support\Facades\Auth;

/**
 * An e-mail address of a list: in full for staff who may see personal data, masked for everyone else (ROL-06).
 */
final class MaskedAddress
{
    public static function of(?string $address): ?string
    {
        if ($address === null) {
            return null;
        }

        return Auth::user()?->can('view_personal_data') ? $address : NotificationTemplates::mask($address);
    }
}
