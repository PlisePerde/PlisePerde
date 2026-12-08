<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Cart;
use App\Services\Analytics\EcommerceEvents;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;

/**
 * The five stages of the payment page in order (SPT-17, checkout stage table): 1 address, 2 delivery, 3 payment, 4 notes and legal
 * confirmations, 5 summary and coupon. A stage opens only after the server accepted every stage before it; when a change makes an
 * earlier stage invalid, the page goes back to it. Placing the order validates all of them again.
 * The component declares the checkout fields, `cart`, `checkoutRules()`, `stageBlocker()` and `reconcileRegion()`.
 */
trait ManagesCheckoutStages
{
    public const int STAGES = 5;

    /** The furthest stage the visitor may see. */
    #[Locked]
    public int $stage = 1;

    public function completeStage(int $stage): void
    {
        $this->formError = null;
        $this->reconcileRegion();

        if ($stage < 1 || $stage >= self::STAGES || $stage > $this->stage) {
            return;
        }

        $rules = array_intersect_key($this->checkoutRules(), array_flip(self::stageFields($stage)));

        if ($rules !== []) {
            $this->validate($rules);
        }

        $blocker = $this->stageBlocker($stage);

        if ($blocker !== null) {
            $this->formError = $blocker;

            return;
        }

        $this->stage = max($this->stage, $stage + 1);
        $reached = [2 => 'add_shipping_info', 3 => 'add_payment_info'][$stage] ?? null;

        if ($reached !== null && ($event = app(EcommerceEvents::class)->ofCart($reached)) !== null) {
            $this->dispatch('analytics', payload: $event);
        }
    }

    /**
     * Opens an earlier stage again; later stages are checked again before they reopen.
     */
    public function editStage(int $stage): void
    {
        if ($stage >= 1 && $stage <= $this->stage) {
            $this->stage = $stage;
        }
    }

    /**
     * Whether the stage is on the page.
     */
    public function stageOpen(int $stage): bool
    {
        return $stage <= $this->stage;
    }

    /**
     * Goes back to the first earlier stage the current choices no longer satisfy.
     */
    private function revalidateStages(): void
    {
        if ($this->stage === 1 || ! $this->cart instanceof Cart) {
            return;
        }

        $rules = $this->checkoutRules();

        for ($stage = 1; $stage < $this->stage; $stage++) {
            $needed = array_intersect_key($rules, array_flip(self::stageFields($stage)));

            if (($needed !== [] && Validator::make($this->all(), $needed)->fails()) || $this->stageBlocker($stage) !== null) {
                $this->stage = $stage;

                return;
            }
        }
    }

    /**
     * @return list<string> the checkout fields a stage collects
     */
    public static function stageFields(int $stage): array
    {
        return match ($stage) {
            1 => ['firstName', 'lastName', 'email', 'phone', 'provinceId', 'districtId', 'foreignProvince', 'foreignDistrict', 'neighbourhood', 'addressLine', 'postalCode', 'billingType', 'billingCompany', 'billingTaxOffice', 'billingTaxNumber', 'billingProvinceId', 'billingDistrictId', 'billingProvince', 'billingDistrict', 'billingAddressLine', 'billingPostalCode'],
            2 => ['shippingQuote', 'requestedDate', 'visitDate', 'visitSlot'],
            3 => ['paymentMethod'],
            4 => ['note', 'directions', 'acceptedLegal'],
            default => ['coupon'],
        };
    }
}
