<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Settings\ServiceSettings;

/**
 * Appointment values from the services.* settings, falling back to config/appointments.php while a setting is empty (Q-39).
 */
final readonly class AppointmentSettings
{
    public function __construct(private ServiceSettings $settings) {}

    public function slotMinutes(string $kind): int
    {
        $saved = $this->settings->appointment_slot_minutes[$kind] ?? null;

        return is_numeric($saved) && (int) $saved > 0 ? (int) $saved : (int) (config()->array('appointments.default_slot_minutes')[$kind] ?? config()->integer('appointments.fallback_slot_minutes'));
    }

    public function leadDays(): int
    {
        return $this->settings->appointment_lead_days ?? config()->integer('appointments.default_lead_days');
    }

    /** How many days past the first bookable day a customer may ask for. */
    public function horizonDays(): int
    {
        return $this->settings->booking_horizon_days ?? config()->integer('appointments.request_horizon_days');
    }

    public function travelBufferMinutes(): int
    {
        return max(0, $this->settings->travel_buffer_minutes);
    }

    public function cancelCutoffHours(): int
    {
        return $this->settings->customer_cancel_cutoff_hours ?? config()->integer('appointments.default_cancel_cutoff_hours');
    }

    public function kindEnabled(string $kind): bool
    {
        return match ($kind) {
            'installation' => $this->settings->installation_enabled,
            'measurement', 'survey' => $this->settings->measurement_enabled,
            default => true,
        };
    }
}
