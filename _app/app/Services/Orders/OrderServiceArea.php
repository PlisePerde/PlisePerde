<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Services\Services\ServiceArea;
use stdClass;

/**
 * Whether an order's delivery address lies where the shop's own team works (HZM-02), with its reference-data ids; used by the
 * return pick-up (IAD-48) and the on-site service visit (IAD-73).
 */
final readonly class OrderServiceArea
{
    public function __construct(private ServiceArea $area) {}

    /**
     * @return array{address: stdClass, province_id: int, district_id: int}|null
     */
    public function covered(int $orderId): ?array
    {
        $address = app(DeliveryAddress::class)->of($orderId);

        if ($address === null) {
            return null;
        }

        [$provinceId, $districtId] = $this->area->idsOf((string) $address->province_name, (string) $address->district_name);

        return $provinceId !== null && $districtId !== null && $this->area->covers($provinceId, $districtId)
            ? ['address' => $address, 'province_id' => $provinceId, 'district_id' => $districtId]
            : null;
    }
}
