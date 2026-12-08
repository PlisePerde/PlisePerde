<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Models\District;
use App\Models\Province;

/**
 * What a staff member can pick while taking down an appointment request.
 */
final readonly class AppointmentChoices
{
    public function __construct(private AppointmentSettings $settings, private ServiceArea $area) {}

    /**
     * @return array<string, string> the switched-on visit kinds
     */
    public function kinds(): array
    {
        $kinds = array_filter(array_map(strval(...), config()->array('appointments.kinds')), $this->settings->kindEnabled(...));

        return array_combine($kinds, array_map(static fn (string $kind): string => (string) __('mail.appointment.kind.'.$kind), $kinds));
    }

    /**
     * @return array<int, string> the provinces that take visits
     */
    public function provinces(): array
    {
        return array_column(array_map(static fn (Province $province): array => ['id' => $province->id, 'name' => (string) $province->name], $this->area->provinces()), 'name', 'id');
    }

    /**
     * @return array<int, string>
     */
    public function districts(int $provinceId): array
    {
        return District::query()->where('province_id', $provinceId)->where('is_active', true)->orderBy('name_folded')->pluck('name', 'id')->map(static fn (mixed $name): string => (string) $name)->all();
    }

    /**
     * @return array<string, string>
     */
    public function slots(): array
    {
        $slots = array_map(strval(...), array_keys(config()->array('appointments.slot_ranges')));

        return array_combine($slots, array_map(static fn (string $slot): string => (string) __('order_ops.new_appointment.slots.'.$slot), $slots));
    }

    /** The day part a calendar hour lies in; the first part before it begins. */
    public function slotOfHour(int $hour): ?string
    {
        $found = null;

        foreach (config()->array('appointments.slot_ranges') as $slot => $range) {
            if ($found === null || $hour >= (int) substr((string) $range[0], 0, 2)) {
                $found = (string) $slot;
            }
        }

        return $found;
    }
}
