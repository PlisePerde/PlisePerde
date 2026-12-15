<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Cart;

/**
 * What the visitor typed on the payment page survives a reload: the fields and the furthest stage reached are kept in the server
 * session, tied to the cart, and put back on the next load; the stages are then checked again, so a stage whose data no longer
 * holds (a changed cart, a vanished shipping offer) opens again. The legal confirmations are not kept: they are ticked on the page
 * that shows the texts. The draft goes with the order.
 */
trait RemembersCheckoutDraft
{
    private const string DRAFT_SESSION_KEY = 'checkout.draft';

    /**
     * @var list<string> the fields put back after a reload
     */
    private const array DRAFT_FIELDS = [
        'firstName', 'lastName', 'email', 'phone', 'phoneCountry', 'countryCode', 'foreignProvince', 'foreignDistrict', 'provinceId',
        'districtId', 'savedAddress', 'saveToBook', 'addressLine', 'postalCode', 'billingSame', 'billingType', 'billingCompany',
        'billingTaxOffice', 'billingTaxNumber', 'billingProvinceId', 'billingDistrictId', 'billingProvince', 'billingDistrict',
        'billingAddressLine', 'billingPostalCode', 'shippingQuote', 'requestedDate', 'visitDate', 'visitSlot', 'paymentMethod', 'note',
        'directions',
    ];

    public function dehydrateRemembersCheckoutDraft(): void
    {
        $cartId = $this->cart?->id;

        if ($this->orderPlaced || ! is_int($cartId)) {
            return;
        }

        session()->put(self::DRAFT_SESSION_KEY, [
            'cart' => $cartId,
            'stage' => $this->stage,
            'fields' => array_intersect_key($this->all(), array_flip(self::DRAFT_FIELDS)),
        ]);
    }

    /**
     * Called at the end of mount, after the defaults: a kept value wins over them, an unknown key or a value of another type is skipped.
     */
    private function restoreCheckoutDraft(): void
    {
        $draft = session()->get(self::DRAFT_SESSION_KEY);

        if (! is_array($draft) || ! $this->cart instanceof Cart || ($draft['cart'] ?? null) !== $this->cart->id || ! is_array($draft['fields'] ?? null)) {
            return;
        }

        foreach (array_intersect_key($draft['fields'], array_flip(self::DRAFT_FIELDS)) as $field => $value) {
            if (get_debug_type($value) === get_debug_type($this->{$field})) {
                $this->{$field} = $value;
            }
        }

        $stage = $draft['stage'] ?? 1;
        $this->stage = is_int($stage) ? max(1, min($stage, self::STAGES)) : 1;
        $this->revalidateStages();
    }

    private function forgetCheckoutDraft(): void
    {
        session()->forget(self::DRAFT_SESSION_KEY);
    }
}
