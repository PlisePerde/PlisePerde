<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\ProductionSheetVersion;
use App\Models\Order;
use App\Services\Identity\PhoneDisplay;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Orders\DeliveryAddress;
use App\Services\Orders\LineOptions;
use App\Services\Production\CutSheetPrints;
use App\Services\Production\WorkshopJobLink;
use App\ValueObjects\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The data of the workshop sheet (documents.md §3). What a version may not show is never put into the data set, so a
 * template mistake cannot leak it (DOK-23, DOK-24). Cut results come from the job's stored cut sheet; nothing is computed
 * here or in the template (Q-10).
 */
final readonly class ProductionSheetData
{
    public function __construct(private MoneyFormatter $formatter, private SizeFormatter $sizes, private LineOptions $options, private Code128 $barcodes, private Qr $qr, private WorkshopJobLink $jobLink, private PhoneDisplay $phones) {}

    /**
     * @return array<string, mixed>
     */
    public function for(Order $order, ProductionSheetVersion $version, string $locale, ?int $productionJobId = null): array
    {
        $money = fn (int $minor): string => $this->formatter->format(Money::ofMinor($minor, $order->currency_code, (int) $order->currency_exponent), $locale, exact: true);

        return [
            'customer' => $this->customer($order, $version),
            'note' => $version->isOffice() ? $order->getAttribute('customer_note') : null,
            'total' => $version->withPrices ? $money($order->total_minor) : null,
            'jobs' => array_values(DB::table('production_jobs as j')->join('order_items as i', 'i.id', '=', 'j.order_item_id')
                ->where('j.order_id', $order->id)->when($productionJobId !== null, static fn ($query) => $query->where('j.id', $productionJobId))
                ->orderBy('i.line_no')
                ->get(['j.id as job_id', 'j.public_id as job_public_id', 'j.cut_sheet_snapshot', 'j.capacity_units', 'j.scheduled_date', 'i.id as item_id', 'i.line_no', 'i.product_title_snapshot', 'i.variant_title_snapshot', 'i.options_snapshot', 'i.total_minor'])
                // The packing sheet may travel in the parcel to the customer: it carries no workshop code.
                ->map(fn (stdClass $row): array => $this->job($order, $row, $locale, $version->withPrices ? $money((int) $row->total_minor) : null, ! $version->isPacking()))->all()),
        ];
    }

    /**
     * Office: the whole delivery block. Packing: name and delivery province only. Anonymous and priced-anonymous: nobody.
     *
     * @return list<string>
     */
    private function customer(Order $order, ProductionSheetVersion $version): array
    {
        if (! $version->withCustomer) {
            return [];
        }

        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();
        $address = app(DeliveryAddress::class)->of($order->id);
        $name = $contact === null ? '' : trim($contact->first_name.' '.$contact->last_name);

        if ($version->isPacking()) {
            return array_values(array_filter([$name, (string) ($address->province_name ?? '')]));
        }

        return array_values(array_filter([
            $name,
            $this->phones->format(isset($contact->phone) ? (string) $contact->phone : null),
            (string) ($contact->email ?? ''),
            $address === null ? '' : implode(', ', array_filter([$address->address_line1, $address->address_line2, $address->neighbourhood_name, $address->district_name.' / '.$address->province_name])),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function job(Order $order, stdClass $row, string $locale, ?string $price, bool $withCode): array
    {
        $sheet = (array) json_decode((string) $row->cut_sheet_snapshot, true, 512, JSON_THROW_ON_ERROR);

        return [
            'line_no' => (int) $row->line_no,
            'job' => (string) $row->job_public_id,
            'qr' => $withCode ? $this->qr->dataUri($this->jobLink->url((string) $row->job_public_id)) : null,
            // A second sheet of the same job says so, so one blind is not cut twice (F-01).
            'reprint' => app(CutSheetPrints::class)->wasPrinted((int) $row->job_id),
            'barcode' => $this->barcodes->dataUri($order->public_id.'-'.$row->line_no),
            'barcode_text' => $order->public_id.'-'.$row->line_no,
            'name' => (string) $row->product_title_snapshot,
            'options' => $this->options->labels($row),
            'size' => isset($sheet['width_mm'], $sheet['height_mm']) ? $this->sizes->millimetreSize((int) $sheet['width_mm'], (int) $sheet['height_mm'], $locale) : null,
            'quantity' => (int) $row->capacity_units,
            'due' => $row->scheduled_date === null ? null : Carbon::parse((string) $row->scheduled_date)->settings(['locale' => $locale])->isoFormat('L'),
            'price' => $price,
            // A job made without a recipe has no cut sizes or materials; the sheet says so instead of looking complete (B-002).
            'recipe_missing' => ($sheet['outputs'] ?? []) === [] && ($sheet['materials'] ?? []) === [],
            'outputs' => $sheet['outputs'] ?? [],
            'holes' => $sheet['holes_mm'] ?? [],
            // The snapshot keeps base units (mm2, piece); the sheet reads them as the workshop counts (B-005).
            'materials' => array_map(static fn (array $material): array => $material + ['readable' => MaterialQuantity::format((int) $material['quantity'], (string) $material['unit'])], (array) ($sheet['materials'] ?? [])),
            'lots' => $this->lots((int) $row->job_id, (int) $row->item_id),
        ];
    }

    /**
     * Batch numbers of the material lots issued to this line, from the stock ledger.
     *
     * @return list<string>
     */
    private function lots(int $jobId, int $itemId): array
    {
        return array_values(DB::table('inventory_movements as m')->join('material_lots as l', 'l.id', '=', 'm.material_lot_id')
            ->join('materials as mat', 'mat.id', '=', 'm.material_id')
            ->where(static fn ($query) => $query->where('m.production_job_id', $jobId)
                ->orWhereIn('m.reservation_id', DB::table('inventory_reservations')->where('order_item_id', $itemId)->select('id')))
            ->orderBy('mat.code_key')->orderBy('l.lot_code')
            ->get(['mat.code_key', 'l.lot_code'])
            ->map(static fn (stdClass $row): string => $row->code_key.': '.$row->lot_code)->unique()->all());
    }
}
