<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Models\Appointment;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Services\Services\ServiceArea;

/**
 * Who has the appointments page at /randevular/ (CK-005, Q-114): a member with at least one saved address inside the service area
 * (`services.service_provinces` less `services.excluded_districts`, HZM-01), or with an appointment already on record so it can still
 * be followed, changed or cancelled. Everyone else does not see the page or its menu entry; no "not available" text is shown.
 */
final readonly class AppointmentAccess
{
    public function __construct(private ServiceArea $area) {}

    public function allows(User $user): bool
    {
        return $this->hasCoveredAddress($user) || Appointment::query()->where('user_id', $user->id)->exists();
    }

    public function hasCoveredAddress(User $user): bool
    {
        $places = CustomerAddress::query()->where('user_id', $user->id)->whereNotNull('province_id')->whereNotNull('district_id')
            ->distinct()->get(['province_id', 'district_id']);

        foreach ($places as $place) {
            if ($this->area->covers($place->province_id, $place->district_id)) {
                return true;
            }
        }

        return false;
    }
}
