<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Zone;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;

/**
 * What a zone offers, read from the rules that really apply (BLG-05): carriers bound to the zone, payment methods the checkout
 * allows there and the visit kinds that need a service area. Domestic zones get the card, cash-on-delivery and service rules;
 * other zones are limited to bank transfer and the WhatsApp order (ODM-41).
 */
final readonly class ZoneAssignments
{
    private const string DOMESTIC_TAX_MODE = 'domestic';

    public function __construct(private PaymentSettings $payments) {}

    /**
     * @return list<string> carrier names that are active in the zone
     */
    public function carriers(Zone $zone): array
    {
        return array_values(DB::table('shipping_carriers as c')
            ->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')
            ->where('z.zone_id', $zone->id)->where('z.is_active', true)->where('c.is_active', true)
            ->orderBy('c.sort_order')->pluck('c.name')->map(strval(...))->values()->all());
    }

    /**
     * @return list<string> payment method keys
     */
    public function paymentMethods(Zone $zone): array
    {
        $domestic = $zone->tax_mode === self::DOMESTIC_TAX_MODE;
        $methods = [];

        foreach ([['iyzico', $domestic && $this->payments->iyzico_enabled], ['paytr', $domestic && $this->payments->paytr_enabled], ['bank_transfer', $this->payments->bank_transfer_enabled], ['cash_on_delivery', $domestic && $this->payments->cash_on_delivery_enabled], ['whatsapp_order', ! $domestic && $this->payments->whatsapp_order_enabled]] as [$key, $offered]) {
            if ($offered) {
                $methods[] = $key;
            }
        }

        return $methods;
    }

    /**
     * @return list<string> visit kinds offered in the zone
     */
    public function serviceKinds(Zone $zone): array
    {
        return $zone->tax_mode === self::DOMESTIC_TAX_MODE ? array_values(array_map(strval(...), config()->array('appointments.area_kinds'))) : [];
    }
}
