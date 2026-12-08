<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\ProductionJobStatus;
use App\Services\Purchasing\MaterialCosting;
use App\Services\Regions\BaseCurrency;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Material cost of order lines (SAT-29, SAT-31): a finished line costs what was issued and wasted for it, each at the
 * average cost recorded at that moment (else the purchase price list); a line whose production is not finished costs its
 * recipe quantities at the current cost and is marked estimated. A material without any usable cost makes the line unknown.
 * With the price list only (SAT-34) every quantity is priced with today's supplier prices.
 */
final readonly class LineMaterialCost
{
    private const array FINISHED = [ProductionJobStatus::Done->value, ProductionJobStatus::QcPassed->value];

    public function __construct(private BaseCurrency $baseCurrency) {}

    /**
     * @param  Collection<int, stdClass>  $items  order lines: id, production_snapshot
     * @return array<int, array{cost: int|null, estimated: bool}> order item id => cost in base minor units
     */
    public function for(Collection $items, bool $priceListOnly = false): array
    {
        $ids = array_values($items->map(static fn (stdClass $item): int => (int) $item->id)->all());
        $issued = $this->issued($ids);
        $jobs = DB::table('production_jobs')->whereIn('order_item_id', $ids)->pluck('status', 'order_item_id');
        $open = DB::table('inventory_reservations')->whereIn('order_item_id', $ids)->whereNull('closed_at')->distinct()->pluck('order_item_id')->flip();
        $priceList = $this->priceList();
        $current = null;
        $result = [];

        foreach ($items as $item) {
            $id = (int) $item->id;
            $rows = $issued->get($id, collect());
            $job = $jobs->get($id);
            $finished = $job === null ? ($rows->isNotEmpty() && ! $open->has($id)) : in_array($job, self::FINISHED, true);

            if ($finished) {
                $result[$id] = ['cost' => $this->issuedCost($rows, $priceList, $priceListOnly), 'estimated' => false];

                continue;
            }

            $snapshot = $item->production_snapshot === null ? [] : (array) json_decode((string) $item->production_snapshot, true, 512, JSON_THROW_ON_ERROR);
            $planned = (array) ($snapshot['materials'] ?? []);
            $current ??= DB::table('materials')->whereNotNull('cost_numerator_minor')->pluck('cost_numerator_minor', 'id');
            $result[$id] = ['cost' => $planned === [] ? null : $this->plannedCost($planned, $current, $priceList, $priceListOnly), 'estimated' => $planned !== []];
        }

        return $result;
    }

    /**
     * Issued and wasted quantities per line and material, with the value they left stock at.
     *
     * @param  list<int>  $itemIds
     * @return Collection<int, Collection<int, stdClass>>
     */
    private function issued(array $itemIds): Collection
    {
        $issues = DB::table('inventory_movements as m')->join('inventory_reservations as r', 'r.id', '=', 'm.reservation_id')
            ->whereIn('r.order_item_id', $itemIds)->where('m.reason', 'production_issue')
            ->select('r.order_item_id', 'm.material_id', 'm.delta_on_hand', 'm.unit_cost_numerator_minor');
        $waste = DB::table('inventory_movements as m')->join('production_jobs as j', 'j.id', '=', 'm.production_job_id')
            ->whereIn('j.order_item_id', $itemIds)->where('m.reason', 'production_waste')
            ->select('j.order_item_id', 'm.material_id', 'm.delta_on_hand', 'm.unit_cost_numerator_minor');

        return DB::query()->fromSub(static fn (Builder $query) => $query->fromSub($issues->unionAll($waste), 'rows'), 'moves')
            ->selectRaw('order_item_id, material_id, -sum(delta_on_hand) as quantity, -sum(delta_on_hand * unit_cost_numerator_minor) as issued_value, sum(case when unit_cost_numerator_minor is null then 1 else 0 end) as unpriced')
            ->groupBy('order_item_id', 'material_id')->get()->groupBy('order_item_id');
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @param  array<int, array{price: int, per: int}>  $priceList
     */
    private function issuedCost(Collection $rows, array $priceList, bool $priceListOnly): ?int
    {
        if ($rows->isEmpty()) {
            return null;
        }

        $total = 0;

        foreach ($rows as $row) {
            if (! $priceListOnly && (int) $row->unpriced === 0) {
                // cost at the moment of issue, average cost scaled by MaterialCosting::SCALE (SAT-29)
                $total += $this->halfUp((int) $row->issued_value, MaterialCosting::SCALE);

                continue;
            }

            $price = $priceList[(int) $row->material_id] ?? null;

            if ($price === null) {
                return null;
            }

            $total += $this->halfUp((int) $row->quantity * $price['price'], $price['per']);
        }

        return $total;
    }

    /**
     * @param  array<int|string, mixed>  $planned  material id => recipe quantity of the whole line
     * @param  Collection<int, mixed>  $current  material id => average cost scaled by MaterialCosting::SCALE
     * @param  array<int, array{price: int, per: int}>  $priceList
     */
    private function plannedCost(array $planned, Collection $current, array $priceList, bool $priceListOnly): ?int
    {
        $total = 0;

        foreach ($planned as $materialId => $quantity) {
            $average = $priceListOnly ? null : $current->get((int) $materialId);
            $price = $average !== null ? ['price' => (int) $average, 'per' => MaterialCosting::SCALE] : ($priceList[(int) $materialId] ?? null);

            if ($price === null) {
                return null;
            }

            $total += $this->halfUp((int) $quantity * $price['price'], $price['per']);
        }

        return $total;
    }

    /**
     * Preferred supplier first, then the cheapest per unit; prices in other currencies are ignored.
     *
     * @return array<int, array{price: int, per: int}> material id => price of `per` units
     */
    private function priceList(): array
    {
        $costs = [];

        foreach (DB::table('supplier_materials')->where('currency_code', $this->baseCurrency->code())->orderByDesc('is_preferred')->orderByRaw('unit_price_minor * 1.0 / price_unit_qty')->get(['material_id', 'unit_price_minor', 'price_unit_qty']) as $row) {
            $costs[(int) $row->material_id] ??= ['price' => (int) $row->unit_price_minor, 'per' => (int) $row->price_unit_qty];
        }

        return $costs;
    }

    private function halfUp(int $number, int $divisor): int
    {
        return intdiv($number * 2 + $divisor, 2 * $divisor);
    }
}
