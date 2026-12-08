<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Contracts\AdminLinks;
use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\Appointment;
use App\Models\User;
use Throwable;

/**
 * Tells the staff who manage appointments, in the panel, that a customer did not accept an installation (HZM-41). The message
 * carries a link only, never the customer's data; a failure here never undoes the dispute.
 */
final class AppointmentDisputeAlert
{
    public function raise(Appointment $appointment): int
    {
        $sent = 0;

        try {
            $url = app(AdminLinks::class)->appointment($appointment->public_id);
        } catch (Throwable $exception) {
            // The dispute is already saved; without the link there is no alert, and the failure is reported instead of undoing it.
            report($exception);

            return $sent;
        }

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if (! $user->can('Update:Appointment')) {
                continue;
            }

            try {
                app(StaffInbox::class)->deliver($user, new StaffNotice((string) __('admin.appointments.dispute_alert'), StaffNoticeLevel::Danger, actionLabel: (string) __('admin.appointments.open'), actionUrl: $url));
                $sent++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $sent;
    }
}
