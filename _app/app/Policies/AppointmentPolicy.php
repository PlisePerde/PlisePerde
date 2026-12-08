<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Appointment;
use Illuminate\Foundation\Auth\User as AuthUser;
use Illuminate\Support\Facades\DB;

/**
 * Appointments carry customer contact data; the "Appointment" permissions of the role matrix decide (Admin full, Sales edit, Workshop view).
 */
final class AppointmentPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Appointment';
    }

    /**
     * Contact name, phone and address: everyone with `view_personal_data`, or a member of the assigned team holding
     * `view_assigned_personal_data` (ROL-05, Q-35).
     */
    public function viewPersonalData(AuthUser $user, Appointment $appointment): bool
    {
        if ($user->can('view_personal_data')) {
            return true;
        }

        return $user->can('view_assigned_personal_data')
            && $appointment->installation_team_id !== null
            && DB::table('installation_team_members')
                ->where('user_id', $user->getAuthIdentifier())
                ->where('installation_team_id', $appointment->installation_team_id)
                ->exists();
    }
}
