<?php

declare(strict_types=1);

namespace App\Policies;

use App\Services\Content\DraftContentDiscard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Posts are archived, never deleted: their address stays reserved and old links keep a 410. The one exception is a draft that
 * never went live (DraftContentDiscard, TD-105).
 */
final class PostPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Post';
    }

    #[\Override]
    public function delete(AuthUser $user, ?Model $record = null): bool
    {
        return $record instanceof Model && parent::delete($user) && app(DraftContentDiscard::class)->allows($record);
    }

    #[\Override]
    public function deleteAny(AuthUser $user): bool
    {
        return false;
    }
}
