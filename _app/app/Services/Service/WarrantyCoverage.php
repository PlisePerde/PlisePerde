<?php

declare(strict_types=1);

namespace App\Services\Service;

use App\Models\Order;
use App\Services\Warranty\WarrantyRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Suggests the warranty result of a fault (IAD-72). It is only a suggestion; the admin decides. No delivery date or an
 * unclear component means "needs inspection"; a clear component without a term, or past its term, is out of warranty.
 */
final readonly class WarrantyCoverage
{
    private const array COMPONENT_OF_FAULT = [
        'motor_not_working' => 'motor',
        'remote_control' => 'motor',
        'mechanism' => 'mechanism',
        'fabric' => 'fabric',
    ];

    public function __construct(private WarrantyRegistry $registry) {}

    /**
     * The registration the fault's part is covered by (after suggest() has registered the order), or null.
     */
    public function registrationId(int $orderItemId, string $faultType): ?int
    {
        $component = self::COMPONENT_OF_FAULT[$faultType] ?? null;

        return $component === null ? null : $this->registry->registrationId($orderItemId, $component);
    }

    public function suggest(Order $order, int $orderItemId, string $faultType, ?CarbonImmutable $now = null): string
    {
        $component = self::COMPONENT_OF_FAULT[$faultType] ?? null;
        $deliveredAt = $this->registry->deliveredAt($order);

        if ($component === null || ! $deliveredAt instanceof CarbonImmutable) {
            return 'needs_inspection';
        }

        $terms = (array) json_decode((string) DB::table('order_items')->where('order_id', $order->id)->where('id', $orderItemId)->value('warranty_snapshot'), true);

        foreach ($terms as $term) {
            if (($term['component'] ?? null) === $component) {
                $this->registry->register($order);
                $until = $this->registry->endDate($orderItemId, $component) ?? $deliveredAt->addMonthsNoOverflow((int) $term['months']);

                return ($now ?? CarbonImmutable::now())->lessThanOrEqualTo($until) ? 'in_warranty' : 'out_of_warranty';
            }
        }

        // A line that never got a warranty term is not "out of warranty": nobody decided yet, so the team looks at it (TD-036).
        return $terms === [] ? 'needs_inspection' : 'out_of_warranty';
    }
}
