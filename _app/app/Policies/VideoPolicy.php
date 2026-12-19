<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * The videos of the video page follow the standard permission matrix: the admin and the content editor manage them (roles-permissions.md `video`).
 */
final class VideoPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Video';
    }
}
