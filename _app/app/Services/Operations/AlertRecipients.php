<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Who receives operational alerts (errors, uptime probes, backups): the active users holding an admin role
 * (`ops_alert.recipient_roles`; Q-88, user decision 27.11.2026). When the database cannot be read, or nobody holds
 * such a role yet, the `.env` address keeps the alert deliverable (MON-10, Q-40).
 */
final readonly class AlertRecipients
{
    /**
     * @param  list<string|null>  $extra  further addresses for this alert, e.g. `settings: backup.notification_email`
     * @return list<string> unique addresses; empty only when neither an admin nor a fallback address exists
     */
    public function emails(array $extra = []): array
    {
        $emails = $this->reachesStaff() ? $this->adminEmails() : [];

        if ($emails === []) {
            $emails = [$this->fallback()];
        }

        return array_values(array_unique(array_filter([...$emails, ...$extra], static fn (?string $email): bool => $email !== null && $email !== '')));
    }

    public function fallback(): ?string
    {
        $email = config('ops_alert.email');

        return is_string($email) && $email !== '' ? $email : null;
    }

    /**
     * The same people as panel users, for the notices inside the admin panel; none when the database cannot be read.
     *
     * @return list<User>
     */
    public function users(): array
    {
        try {
            return $this->reachesStaff() ? array_values($this->query()->get()->all()) : [];
        } catch (Throwable) {
            return [];
        }
    }

    private function reachesStaff(): bool
    {
        return app()->environment(config()->array('ops_alert.role_recipient_environments'));
    }

    /**
     * @return Builder<User>
     */
    private function query(): Builder
    {
        return User::query()
            ->whereHas('roles', static fn (Builder $roles): Builder => $roles->whereIn('name', config()->array('ops_alert.recipient_roles')))
            ->where('status', config()->string('ops_alert.recipient_status'))
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    private function adminEmails(): array
    {
        try {
            /** @var list<string> $emails */
            $emails = $this->query()->pluck('email')->all();

            return $emails;
        } catch (Throwable) {
            return [];
        }
    }
}
