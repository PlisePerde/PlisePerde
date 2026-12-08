<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/**
 * Team alerts in the panel's notification centre (BLD-53) for active staff. Who gets one is decided by what the person may work
 * with (BLD-54): an alert names the permission of the screen it belongs to, so the role matrix is the single list of recipients. A
 * failed alert is reported and never stops the business change that raised it.
 */
final readonly class StaffAlerts
{
    public function __construct(private StaffInbox $inbox) {}

    /**
     * To every holder of a permission; the gate gives the super administrator every permission, so asking it covers both.
     *
     * @return int members of staff told
     */
    public function toHolders(string $permission, StaffNotice $notice): int
    {
        return $this->send($notice, static fn (User $user): bool => $user->can($permission));
    }

    /**
     * @param  Closure(User): bool  $mayReceive
     * @return int members of staff told
     */
    public function send(StaffNotice $notice, Closure $mayReceive): int
    {
        return $this->staffWho($mayReceive)->filter(fn (User $user): bool => $this->toUser($user, $notice))->count();
    }

    /**
     * @return Collection<int, User> active members of the team who may work with the screen the alert belongs to
     */
    public function recipientsOf(string $permission): Collection
    {
        return $this->staffWho(static fn (User $user): bool => $user->can($permission));
    }

    public function toUser(User $user, StaffNotice $notice): bool
    {
        try {
            $this->inbox->deliver($user, $notice);

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * @param  Closure(User): bool  $mayReceive
     * @return Collection<int, User>
     */
    private function staffWho(Closure $mayReceive): Collection
    {
        try {
            $staff = User::query()->where('status', UserStatus::Active->value)->whereNull('anonymized_at')
                ->whereHas('roles', static fn (Builder $roles) => $roles->whereIn('name', StaffRole::names()))->get();
        } catch (Throwable $exception) {
            report($exception);

            return new Collection;
        }

        return $staff->filter(static function (User $user) use ($mayReceive): bool {
            try {
                return $mayReceive($user);
            } catch (Throwable $exception) {
                report($exception);

                return false;
            }
        })->values();
    }
}
