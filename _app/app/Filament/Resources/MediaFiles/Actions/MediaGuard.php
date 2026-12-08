<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Exceptions\Media\MediaException;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Shared by the media library actions: the server-side permission check (custom actions are not covered by the resource policy
 * alone) and the way a refused change is reported.
 */
final class MediaGuard
{
    public static function can(string $ability): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can($ability.':Media');
    }

    public static function require(string $ability): void
    {
        abort_unless(self::can($ability), 403);
    }

    public static function refused(MediaException $exception): void
    {
        Notification::make()->danger()->title(__('media_library.errors.'.$exception->reason))->send();
    }
}
