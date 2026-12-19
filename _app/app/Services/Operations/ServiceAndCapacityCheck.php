<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\ProductType;
use App\Services\Production\CapacityWeek;
use App\Settings\ServiceSettings;
use Illuminate\Support\Facades\DB;

/**
 * Launch gaps that leave a switched-on feature silently empty: a service switched on with a product that cannot be sold (without a product the visit is by appointment),
 * and production capacity rows that the planner never reads (TD-181, TD-213).
 */
final readonly class ServiceAndCapacityCheck
{
    private const array SERVICE_PRODUCTS = ['installation_enabled' => 'installation_product_id', 'measurement_enabled' => 'measurement_product_id'];

    public function __construct(private ServiceSettings $services, private CapacityWeek $week) {}

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        foreach (self::SERVICE_PRODUCTS as $switch => $product) {
            $id = $this->services->{$product};

            if ($this->services->{$switch} && $id !== null && DB::table('products')->where('id', $id)->where('type', ProductType::Service->value)->where('status', 'published')->doesntExist()) {
                $problems[] = "services.{$switch} is on but services.{$product} is not a published service product: the service cannot be sold (TD-213).";
            }
        }

        $known = array_map(strval(...), (array) config('production.capacity_keys'));

        foreach (DB::table('production_capacities')->distinct()->pluck('capacity_key') as $key) {
            if (! in_array((string) $key, $known, true)) {
                $problems[] = "production_capacities holds the line \"{$key}\", which is not in production.capacity_keys: the planner never reads it (TD-181).";
            }
        }

        $default = config()->string('production.default_capacity_key');

        if (count($this->week->missingDays($default)) === 7) {
            $problems[] = "No production capacity row is in force today for the line \"{$default}\": the production plan shows no production day (TD-181).";
        }

        return $problems;
    }
}
