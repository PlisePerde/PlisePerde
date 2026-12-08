<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\AddressData;
use App\Data\Checkout\CheckoutData;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Production\ResolvedRecipe;
use App\Data\Regions\PriceQuote;
use App\Enums\CustomerType;
use App\Enums\OrderAddressKind;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Production\RecipeException;
use App\Models\CartItem;
use App\Models\Material;
use App\Models\Option;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Inventory\InventoryLedger;
use App\Services\Inventory\SupplyLeadTime;
use App\Services\Localization\Locales;
use App\Services\Orders\LineOptions;
use App\Services\Production\RecipeResolver;
use App\Services\Purchasing\BackorderAllocator;
use App\Services\Segments\BuyerKeys;
use App\Services\Warranty\WarrantySnapshot;
use App\Settings\InventorySettings;
use App\Settings\PaymentSettings;
use App\Settings\ShippingSettings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Writes the rows of an order being placed: its lines with their tax and reserved materials, the contact copy and the two
 * addresses. It runs inside PlaceOrder's transaction, so a failure here leaves no order without its stock (AC-DB-05).
 */
final readonly class OrderRecorder
{
    public function __construct(
        private WarrantySnapshot $warranties,
        private RecipeResolver $recipes,
        private InventoryLedger $ledger,
        private PaymentSettings $payments,
        private InventorySettings $inventory,
        private BackorderAllocator $backorders,
        private SupplyLeadTime $leadTime,
        private BuyerKeys $buyerKeys,
        private ShippingSettings $shippingSettings,
        private LineOptions $lineOptions,
    ) {}

    /**
     * Points each service order line at the line it was bought with (HZM-10).
     *
     * @param  array<int, array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}>  $lines
     */
    public function linkServiceLines(Order $order, array $lines): void
    {
        $ids = OrderItem::query()->where('order_id', $order->id)->pluck('id', 'configuration_hash')->all();

        foreach ($lines as $line) {
            $parent = $line['item']->parent_line_hash;

            if ($parent !== null && isset($ids[$parent], $ids[$line['item']->configuration_hash])) {
                DB::table('order_items')->where('id', $ids[$line['item']->configuration_hash])->update(['parent_order_item_id' => $ids[$parent]]);
            }
        }
    }

    /**
     * @param  array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}  $line
     * @return array{item: OrderItem, config: ValidConfiguration} the written line; its stock is reserved later by reserve()
     */
    public function line(Order $order, int $lineNo, array $line): array
    {
        $config = $line['config'];
        $quote = $line['quote'];
        $product = $config->product->loadMissing('taxClass');
        $identity = $this->identity($config, $order->locale);

        $item = new OrderItem([
            'order_id' => $order->id,
            'line_no' => $lineNo,
            'item_kind' => $identity['item_kind'],
            'product_id' => $product->id,
            'variant_id' => $config->variant->id,
            'configuration_hash' => $line['item']->configuration_hash,
            'sku_snapshot' => $config->variant->sku_key,
            'product_title_snapshot' => $identity['product_title_snapshot'],
            'variant_title_snapshot' => $this->lineOptions->variantTitle($config, $order->locale),
            'room_label' => $line['item']->room_label,
            'options_snapshot' => $this->lineOptions->snapshot($config, $line['breakdown']->optionLines, $order->locale),
            'price_breakdown_snapshot' => $line['breakdown']->toArray(),
            'pricing_strategy' => $line['breakdown']->strategy,
            'width_mm' => $identity['width_mm'],
            'height_mm' => $identity['height_mm'],
            // FYT-17b: every line priced by size keeps its billed area; lines without a size have none.
            'billable_area_mm2' => $line['breakdown']->billableAreaMm2,
            'light_transmission_key' => $this->lightTransmission($config),
            'tax_class_code_snapshot' => (string) $product->taxClass?->code_key,
            'is_withdrawal_exempt' => $identity['is_withdrawal_exempt'],
            'warranty_snapshot' => $this->warranties->for($product->id, $config->optionIds()),
            'unit_price_snapshot_minor' => $quote->unitNetMinor,
            'price_includes_tax' => $order->prices_include_tax,
            'quantity' => $quote->quantity,
            'line_subtotal_minor' => $quote->lineNetMinor,
            'discount_minor' => $line['discount'],
            'net_minor' => $quote->lineNetMinor - $line['discount'],
            'tax_minor' => $line['tax'],
            'total_minor' => $quote->lineNetMinor - $line['discount'] + $line['tax'],
        ]);
        $item->save();

        DB::table('order_item_tax_lines')->insert([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'sequence' => 1,
            'tax_code' => $quote->tax->taxCode,
            'rate_numerator' => $quote->tax->rateNumerator,
            'rate_denominator' => $quote->tax->rateDenominator,
            'taxable_minor' => $quote->lineNetMinor - $line['discount'],
            'tax_minor' => $line['tax'],
            'inclusive_in_display_price' => $order->prices_include_tax,
        ]);

        return ['item' => $item, 'config' => $config];
    }

    /**
     * Which promotion took what from which line (`order_item_discounts`, KMP-26, SMK-05); an offer's own discount is recorded as the
     * offer's.
     *
     * @param  list<array{line_no: int, promotion_id: int, offer_id: int|null, amount_minor: int}>  $records
     */
    public function discounts(int $orderId, array $records): void
    {
        $items = OrderItem::query()->where('order_id', $orderId)->pluck('id', 'line_no')->all();
        $sequence = [];

        foreach ($records as $record) {
            $itemId = (int) $items[$record['line_no']];
            $sequence[$itemId] = ($sequence[$itemId] ?? 0) + 1;

            DB::table('order_item_discounts')->insert([
                'order_id' => $orderId, 'order_item_id' => $itemId, 'sequence' => $sequence[$itemId], 'amount_minor' => $record['amount_minor'],
                'source' => $record['offer_id'] === null ? 'promotion' : 'offer',
                'promotion_id' => $record['offer_id'] === null ? $record['promotion_id'] : null,
                'offer_id' => $record['offer_id'],
            ]);
        }
    }

    /**
     * The light class derived from the chosen fabric (KAT-16); null when the line has no fabric or the fabric has no class.
     */
    private function lightTransmission(ValidConfiguration $config): ?string
    {
        return array_find($config->options, static fn (Option $option): bool => $option->light_transmission_key !== null)?->light_transmission_key?->value;
    }

    /**
     * What a line is, as the order stores it and as the legal texts name it before the order exists (MSF-02, MSF-13).
     *
     * @return array{item_kind: string, product_title_snapshot: string, width_mm: int|null, height_mm: int|null, is_withdrawal_exempt: bool}
     */
    public function identity(ValidConfiguration $config, string $locale): array
    {
        $product = $config->product;
        $isMeasured = $product->type->requiresDimensions();

        return [
            'item_kind' => $product->type->value,
            'product_title_snapshot' => (string) ($product->translated('name', $locale) ?? $product->translated('name', app(Locales::class)->default()->code) ?? $config->variant->sku_key),
            'width_mm' => $isMeasured ? $config->widthMm : null,
            'height_mm' => $isMeasured ? $config->heightMm : null,
            'is_withdrawal_exempt' => $product->type->isWithdrawalExempt(),
        ];
    }

    /**
     * Resolves every line's materials, copies the result onto its order line and reserves them until payment is due, in ascending
     * material id so two orders can never lock the same levels in opposite order (DBA-17). It runs last in the order transaction:
     * the stock levels come after the cart, the order, the promotion counters and the payment rows in the global lock order.
     * Any failure aborts the whole checkout transaction, so no order exists without its stock (AC-DB-05).
     *
     * @param  list<array{item: OrderItem, config: ValidConfiguration}>  $written
     *
     * @throws RecipeException
     * @throws InsufficientStockException
     */
    public function reserve(Order $order, array $written): void
    {
        $needs = [];

        foreach ($written as ['item' => $item, 'config' => $config]) {
            $recipe = $this->recipes->resolve($config);

            if (! $recipe instanceof ResolvedRecipe) {
                continue;
            }

            // A stocked item has no recipe sheet, so nothing is copied onto its line (ck_order_items_bom); its reservation names the material.
            if ($recipe->billOfMaterialsId !== null) {
                DB::table('order_items')->where('id', $item->id)->update(['bill_of_materials_id' => $recipe->billOfMaterialsId, 'production_snapshot' => json_encode($recipe->toSnapshot(), JSON_THROW_ON_ERROR)]);
            }

            foreach ($recipe->materials as $materialId => $quantity) {
                $needs[] = ['material_id' => $materialId, 'item_id' => $item->id, 'quantity' => $quantity, 'cart_hash' => $item->configuration_hash];
            }
        }

        if ($needs === []) {
            return;
        }

        usort($needs, static fn (array $a, array $b): int => [$a['material_id'], $a['item_id']] <=> [$b['material_id'], $b['item_id']]);
        $expiresAt = $order->payment_due_at ?? now()->addMinutes($this->payments->card_reservation_minutes);
        // One query for every material of the order, not one per material (S2-7-008).
        $materials = Material::query()->findOrFail(array_values(array_unique(array_column($needs, 'material_id'))))->keyBy('id');

        $this->ledger->lockLevels(array_column($needs, 'material_id'));

        foreach ($needs as ['material_id' => $materialId, 'item_id' => $itemId, 'quantity' => $quantity, 'cart_hash' => $hash]) {
            try {
                $this->ledger->reserve($materials->get($materialId) ?? throw (new ModelNotFoundException)->setModel(Material::class, [$materialId]), $order->id, $itemId, $quantity, $expiresAt, 'reserve:item:'.$itemId.':material:'.$materialId);
            } catch (InsufficientStockException) {
                // Q-60: the order is still taken; the missing material waits for the supplier and its lead time is added to delivery
                if (! $this->inventory->allow_backorder) {
                    throw InsufficientStockException::onLine($materialId, $quantity, $hash);
                }
                $this->backorders->record($order->id, $itemId, $materialId, $quantity, $this->leadTime->daysFor($materialId));
            }
        }
    }

    public function contact(Order $order, CheckoutData $data): void
    {
        DB::table('order_contacts')->insert([
            'order_id' => $order->id,
            'email' => $data->email,
            'phone' => $data->phone,
            'first_name' => $data->firstName,
            'last_name' => $data->lastName,
        ]);
        // What "first purchase" is later answered from for a guest (KMP-19): keys only, never the contact itself.
        $this->buyerKeys->record($order->id, $data->email, $data->phone);
    }

    public function address(int $orderId, string $kind, AddressData $address): void
    {
        DB::table('order_addresses')->insert([
            'order_id' => $orderId,
            'kind' => $kind,
            'customer_type' => CustomerType::fromCorporate($address->isCorporate())->value,
            'first_name' => $address->firstName,
            'last_name' => $address->lastName,
            'company_name' => $address->companyName,
            'tax_office' => $address->taxOffice,
            'tax_number' => $address->taxNumber,
            'country_code' => $address->countryCode,
            'province_name' => $address->provinceName,
            'district_name' => $address->districtName,
            'neighbourhood_name' => $address->neighbourhoodName,
            'address_line1' => $address->addressLine1,
            'address_line2' => $address->addressLine2,
            'postal_code' => $address->postalCode,
            'directions' => $address->directions,
            'phone' => $address->phone,
            // Q-125: only the invoice address of a person keeps the T.C. identity number, encrypted like the address book copy.
            'national_id' => $kind === OrderAddressKind::Billing->value && ! $address->isCorporate() && $address->nationalId !== null ? Crypt::encryptString($address->nationalId) : null,
        ]);
    }

    /**
     * The tax line of the shipping charge the customer pays.
     *
     * @param  array{code: string, numerator: int, denominator: int}  $rate
     */
    public function shippingTaxLine(int $orderId, array $rate, int $taxableMinor, int $taxMinor): void
    {
        DB::table('order_shipping_tax_lines')->insert([
            'order_id' => $orderId, 'sequence' => 1, 'tax_code' => $rate['code'], 'rate_numerator' => $rate['numerator'], 'rate_denominator' => $rate['denominator'],
            'taxable_minor' => $taxableMinor, 'tax_minor' => $taxMinor, 'inclusive_in_display_price' => $this->shippingSettings->rates_include_tax,
        ]);
    }
}
