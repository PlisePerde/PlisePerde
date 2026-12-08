<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * How the audit log names who caused an entry. The developer's protected maintenance account never shows (ADR 0298, CK-029): its
 * entries read as the neutral "system" actor in the list, the detail view and the export, and a search for its name finds nothing.
 */
final class AuditCauserLabel
{
    /**
     * The name to show, the neutral label for the protected account, or null when the entry has no causer.
     */
    public static function of(?Model $causer): ?string
    {
        if (! $causer instanceof User) {
            return $causer?->getAttribute('name') === null ? null : (string) $causer->getAttribute('name');
        }

        return $causer->is_protected ? (string) __('audit_log.system_actor') : $causer->name;
    }

    /**
     * Narrows a query of audit entries to those whose visible causer name contains the text; the protected account is never matched.
     *
     * @param  Builder<covariant Model>  $query
     * @return Builder<covariant Model>
     */
    public static function whereNameContains(Builder $query, string $search): Builder
    {
        $like = '%'.addcslashes($search, '\\%_').'%';

        return $query->where(static fn (Builder $inner) => $inner->where('causer_type', (new User)->getMorphClass())
            ->whereIn('causer_id', User::query()->listable()->where('name', 'like', $like)->select('users.id')));
    }
}
