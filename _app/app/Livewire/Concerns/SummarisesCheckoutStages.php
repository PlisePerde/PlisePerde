<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Shipping\ShippingOffer;
use App\Services\Identity\PhoneDisplay;

/**
 * What the payment page says about itself: the lines of a finished stage, and the field behind a notice that stops a stage.
 * The component declares the checkout fields, `formError`, `methods()`, `offers()`, `districts()` and `provinces()`.
 */
trait SummarisesCheckoutStages
{
    /**
     * @return array<int, string> the chosen answers of a finished stage, in the order they were asked
     */
    public function stageSummary(int $stage): array
    {
        $lines = match ($stage) {
            1 => [
                trim($this->firstName.' '.$this->lastName),
                implode(' · ', array_filter([is_string($e164 = $this->checkoutPhone()) ? app(PhoneDisplay::class)->format($e164) : $this->phone, $this->email])),
                implode(', ', array_filter([$this->addressLine, $this->placeName()])),
            ],
            2 => [$this->chosenOffer(), $this->requestedDate === '' ? '' : __('store.checkout.requested_date').': '.$this->requestedDate],
            3 => [$this->shownTotalMinor === 0 ? __('checkout_flow.nothing_to_pay') : ($this->methods()[$this->paymentMethod] ?? '')],
            4 => [__('ds2_checkout.stage_consent_done')],
            default => [],
        };

        $written = array_values(array_filter(array_map(strval(...), $lines), static fn (string $line): bool => $line !== ''));

        // A finished delivery stage with nothing to choose still says so, instead of folding into an empty box.
        return $written === [] && $stage === 2 ? [(string) __('ds2_checkout.no_delivery_choice')] : $written;
    }

    /**
     * The field a stage notice is about, so the page can mark it and move the focus there; null for a notice about the whole order.
     */
    public function blockedField(): ?string
    {
        return match ($this->formError) {
            null => null,
            (string) __('store.legal.required'), (string) __('store.legal.changed') => 'acceptedLegal',
            (string) __('customer.profile.phone_invalid') => 'phone',
            (string) __('product_extras.region.confirm_required') => 'regionConfirmed',
            (string) __('consumer_rights.late_delivery.required') => 'acceptLateDelivery',
            (string) __('store.checkout.requested_date_early') => 'requestedDate',
            default => null,
        };
    }

    private function placeName(): string
    {
        if (! $this->isDomestic()) {
            return implode(' / ', array_filter([$this->foreignDistrict, $this->foreignProvince]));
        }

        return implode(' / ', array_filter([
            $this->districts($this->provinceId)[(int) $this->districtId] ?? '',
            $this->provinces()[(int) $this->provinceId] ?? '',
        ]));
    }

    private function chosenOffer(): string
    {
        $offer = collect($this->offers())->firstWhere('publicId', $this->shippingQuote);

        return $offer instanceof ShippingOffer ? $offer->carrierName.' — '.$this->offerPrice($offer) : '';
    }
}
