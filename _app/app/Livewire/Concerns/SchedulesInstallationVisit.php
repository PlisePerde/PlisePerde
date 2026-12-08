<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Cart;
use App\Services\Production\DeliveryDateEstimator;
use App\Services\Services\AppointmentSettings;
use App\Settings\ServiceSettings;
use Illuminate\Validation\Rule;

/**
 * A cart with the installation service asks which day and part of the day the customer prefers (SPT-26, HZM-20); the exact time is
 * set after production. The component declares `cartItems` and `cart`.
 */
trait SchedulesInstallationVisit
{
    public string $visitDate = '';

    public string $visitSlot = '';

    public function offersVisitPreference(): bool
    {
        $productId = app(ServiceSettings::class)->installation_product_id;

        return $productId !== null && $this->cartItems->contains('product_id', $productId);
    }

    /**
     * The first day that can be preferred: the lead time of the appointments, and never before the goods can be there (SRV-05), so
     * the customer is not offered a day production cannot meet.
     */
    public function earliestVisitDate(): string
    {
        $lead = now()->addDays(app(AppointmentSettings::class)->leadDays())->toDateString();
        $range = $this->cart instanceof Cart ? app(DeliveryDateEstimator::class)->rangeForCart($this->cart) : null;

        return $range === null ? $lead : max($lead, $range['earliest']->toDateString());
    }

    /**
     * @return list<string>
     */
    public function visitSlots(): array
    {
        return array_keys(config()->array('appointments.slot_start_hour'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function visitRules(): array
    {
        if (! $this->offersVisitPreference()) {
            return [];
        }

        return [
            'visitDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->earliestVisitDate()],
            'visitSlot' => ['required', Rule::in($this->visitSlots())],
        ];
    }
}
