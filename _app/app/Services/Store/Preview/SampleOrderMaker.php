<?php

declare(strict_types=1);

namespace App\Services\Store\Preview;

use App\Actions\Checkout\PlaceOrder;
use App\Data\Checkout\AddressData;
use App\Data\Checkout\CheckoutData;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Shipping\Parcel;
use App\Data\Shipping\ParcelRecord;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Zone;
use App\Services\Cart\CartService;
use App\Services\Legal\LegalAcceptances;
use App\Services\Payments\CashOnDeliveryPayments;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Shipping\OrderShipments;
use App\Services\Shipping\ShipmentPlanner;
use App\Services\Shipping\ShippingQuoter;
use Database\Seeders\Demo\CatalogDemoSeeder;
use Database\Seeders\Demo\VatDemoSeeder;
use Database\Seeders\Reference\ZoneSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Makes the sample order and shipment of a styleguide preview, always inside the open transaction of SampleRecords. It fills in
 * whatever the machine lacks (catalogue, zones, approved contract texts, a carrier) and then uses the storefront's own cart,
 * PlaceOrder and shipment service. Local use only.
 */
final class SampleOrderMaker
{
    private const string REQUEST_KEY_PREFIX = 'styleguide-sample:';

    private const string BUYER_EMAIL = 'sample-buyer@example.test';

    private const string CARRIER_CODE = 'custom';

    private const string TRACKING_NUMBER = 'SAMPLE000001';

    private const int WIDTH_MM = 1000;

    private const int HEIGHT_MM = 1500;

    public function place(): Order
    {
        $this->prepare();
        $locale = app()->getLocale();
        $this->approveLegalTexts($locale);

        $carts = app(CartService::class);
        ['cart' => $cart, 'token' => $token] = $carts->startGuestCart($locale);
        $carts->add($cart, $this->configuration(), null, $token);
        $cart->refresh();

        $quoter = app(ShippingQuoter::class);
        $quoteId = $quoter->isConfigured($cart) ? ($quoter->offers($cart)[0]->publicId ?? null) : null;
        $accepted = array_values(array_map(static fn (array $document): string => $document['code'], app(LegalAcceptances::class)->required($locale)));

        $order = app(PlaceOrder::class)->handle($cart, new CheckoutData(
            self::REQUEST_KEY_PREFIX.Str::ulid(), self::BUYER_EMAIL, '+905550000000', 'Sample', 'Buyer',
            new AddressData('TR', 'İstanbul', 'Kadıköy', 'Örnek Sokak 1', 'Sample', 'Buyer', phone: '+905550000000'), null, PaymentMethod::CashOnDelivery, null,
            shippingQuoteId: $quoteId, acceptedLegalCodes: $accepted,
        ));

        $payments = app(CashOnDeliveryPayments::class);
        $payments->start($order);
        $operator = $this->operator();
        $payments->recordCollection($payments->confirm($order, $operator->id, 'styleguide'), $operator->id);

        $buyer = User::query()->firstOrCreate(['email' => self::BUYER_EMAIL], ['name' => 'Sample Buyer', 'password' => Str::password(32)]);
        DB::table('orders')->where('id', $order->id)->update(['user_id' => $buyer->id]);

        return $order->refresh()->load('items');
    }

    /**
     * Packs the order and ships it through the same service the packing screen uses.
     */
    public function ship(Order $order): Shipment
    {
        DB::table('orders')->where('id', $order->id)->update(['status' => OrderStatus::Packed->value]);
        DB::table('shipping_carriers')->updateOrInsert(['code_key' => self::CARRIER_CODE], ['name' => 'Sample Carrier', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $package = app(ShipmentPlanner::class)->nextPackage($order->id);
        $actor = $this->operator();
        $publicId = app(OrderShipments::class)->create(
            $order->refresh(), self::CARRIER_CODE, $package['quantities'], self::TRACKING_NUMBER, 'styleguide-sample:'.Str::ulid(),
            new ParcelRecord($package['parcel'] ?? new Parcel(1000, 200, 100, 2000)), $actor,
        );

        return Shipment::query()->where('public_id', $publicId)->firstOrFail();
    }

    private function operator(): User
    {
        return User::query()->firstOrCreate(['email' => 'sample-operator@example.test'], ['name' => 'Sample Operator', 'password' => Str::password(32)]);
    }

    private function prepare(): void
    {
        if (! Product::query()->exists()) {
            (new CatalogDemoSeeder)->run();
        }

        if (! Zone::query()->exists()) {
            (new ZoneSeeder)->run();
        }

        (new VatDemoSeeder)->run();
        config(['mail.default' => 'array']);
    }

    /**
     * A contract that is only a draft closes the shop in that language (YSL-09); inside the rolled-back transaction the drafts
     * of the required documents are published so the preview can show them.
     */
    private function approveLegalTexts(string $locale): void
    {
        $required = DB::table('legal_documents')->where('requires_order_acceptance', true)->pluck('id');

        foreach ($required as $documentId) {
            if (DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', $locale)->where('status', 'published')->exists()) {
                continue;
            }

            $draft = DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', $locale)->orderByDesc('version_no')->first();
            $now = now();

            if ($draft !== null) {
                DB::table('legal_document_versions')->where('id', $draft->id)->update([
                    'status' => 'published', 'published_key' => $documentId.':'.$locale, 'approver_name' => 'Sample Approver', 'approved_at' => $now, 'published_at' => $now, 'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('legal_document_versions')->insert([
                'legal_document_id' => $documentId, 'locale' => $locale, 'version_no' => 1, 'body' => 'Sample text', 'content_hash' => hash('sha256', 'Sample text'),
                'status' => 'published', 'published_key' => $documentId.':'.$locale, 'approver_name' => 'Sample Approver', 'approved_at' => $now, 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /**
     * The first product and variant whose default options pass the validator, so it works on any catalogue.
     */
    private function configuration(): ValidConfiguration
    {
        $validator = app(ConfigurationValidator::class);

        foreach (ProductVariant::query()->whereHas('product', static fn ($query) => $query->where('type', 'made_to_measure'))->orderBy('id')->get() as $variant) {
            $options = array_values(ProductOption::query()->where('product_id', $variant->product_id)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
                ->groupBy('option_group_id')->map(static fn ($group): int => (int) $group->pluck('option_id')->first())->all());

            foreach ([$options, []] as $optionIds) {
                try {
                    return $validator->validate(new PriceRequest($variant->product_id, $variant->id, self::WIDTH_MM, self::HEIGHT_MM, $optionIds, 2));
                } catch (InvalidConfigurationException) {
                    continue;
                }
            }
        }

        throw new \RuntimeException('No product of the catalogue accepts a sample configuration.');
    }
}
