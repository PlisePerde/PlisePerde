<?php

declare(strict_types=1);

namespace App\Livewire\Panels;

use App\Services\Notifications\NotificationAudience;
use Filament\Livewire\DatabaseNotifications;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The customer panel's notification window: only what was written for the person as a customer.
 */
final class MemberNotifications extends DatabaseNotifications
{
    /**
     * @return Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>
     */
    #[Unexposed]
    public function getNotificationsQuery(): Builder|Relation
    {
        $query = parent::getNotificationsQuery();
        NotificationAudience::restrictToMember($query);

        return $query;
    }
}
