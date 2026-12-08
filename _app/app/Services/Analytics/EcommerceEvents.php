<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Data\Pricing\PriceBreakdown;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart\CurrentCart;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Pricing\StartingPrice;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * Payloads of the e-commerce events the browser sends to Google and Meta once the visitor has consented (T-4.8.02). The
 * server only describes the event; the browser decides whether to send it. No personal data is ever part of a payload.
 *
 * @phpstan-type Item array{item_id: string, item_name: string, price: float, quantity: int}
 * @phpstan-type Event array{name: string, currency: string, value: float, items: list<Item>, transaction_id?: string, event_id?: string, item_list_name?: string}
 */
final readonly class EcommerceEvents
{
    /** The most products one list event carries. */
    private const int LIST_ITEMS = 20;

    public function __construct(private BaseCurrency $baseCurrency, private StartingPrice $prices, private CurrentCart $carts) {}

    /**
     * @return Event|null
     */
    public function viewItem(Product $product, string $name): ?array
    {
        $breakdown = $this->prices->for($product);

        if (! $breakdown instanceof PriceBreakdown) {
            return null;
        }

        $price = $this->amount($breakdown->unitNetMinor, $this->baseCurrency->exponent());

        return ['name' => 'view_item', 'currency' => $this->baseCurrency->code(), 'value' => $price, 'items' => [['item_id' => $product->public_id, 'item_name' => $name, 'price' => $price, 'quantity' => 1]]];
    }

    /**
     * @return Event
     */
    public function addToCart(Product $product, int $unitNetMinor, int $quantity): array
    {
        $exponent = $this->baseCurrency->exponent();

        return ['name' => 'add_to_cart', 'currency' => $this->baseCurrency->code(), 'value' => $this->amount($unitNetMinor * $quantity, $exponent), 'items' => [['item_id' => $product->public_id, 'item_name' => $this->productName($product), 'price' => $this->amount($unitNetMinor, $exponent), 'quantity' => $quantity]]];
    }

    /**
     * @return Event|null
     */
    public function beginCheckout(): ?array
    {
        return $this->ofCart('begin_checkout');
    }

    /**
     * The visitor's cart under one of the cart events: seen, delivery chosen, payment way chosen.
     *
     * @return Event|null
     */
    public function ofCart(string $name): ?array
    {
        $cart = $this->carts->find();

        if (! $cart instanceof Cart) {
            return null;
        }

        $items = [];
        $valueMinor = 0;
        $exponent = $this->baseCurrency->exponent();

        $rows = DB::table('cart_items as c')->join('products as p', 'p.id', '=', 'c.product_id')->where('c.cart_id', $cart->id)->orderBy('c.id')->get(['p.public_id', 'c.quantity', 'c.quoted_unit_price_minor', 'c.product_id']);
        $products = Product::query()->with('translations')->whereKey($rows->pluck('product_id')->all())->get()->keyBy('id');

        foreach ($rows as $row) {
            $items[] = ['item_id' => (string) $row->public_id, 'item_name' => $this->productName($products->get((int) $row->product_id)), 'price' => $this->amount((int) $row->quoted_unit_price_minor, $exponent), 'quantity' => (int) $row->quantity];
            $valueMinor += (int) $row->quoted_unit_price_minor * (int) $row->quantity;
        }

        // The sum is kept in minor units and turned into a decimal once, at the end: the payload is the only place a decimal amount is wanted.
        return $items === [] ? null : ['name' => $name, 'currency' => $this->baseCurrency->code(), 'value' => $this->amount($valueMinor, $exponent), 'items' => $items];
    }

    /**
     * The first products of a list as the visitor sees it; choosing one of them is reported by the browser from this.
     *
     * @param  list<ListingItem>  $listed
     * @return Event|null
     */
    public function viewList(array $listed, string $listName): ?array
    {
        $items = [];

        // A product without a price is not something a visitor can buy, so it is not reported.
        foreach (array_slice(array_values(array_filter($listed, static fn (ListingItem $item): bool => $item->priceMinor !== null)), 0, self::LIST_ITEMS) as $item) {
            $items[] = ['item_id' => $item->publicId, 'item_name' => $item->name, 'price' => $this->amount((int) $item->priceMinor, $this->baseCurrency->exponent()), 'quantity' => 1];
        }

        return $items === [] ? null : ['name' => 'view_item_list', 'currency' => $this->baseCurrency->code(), 'value' => 0.0, 'items' => $items, 'item_list_name' => $listName];
    }

    /**
     * @return Event a fabric sample was put into the cart; the fabric is named by its public value key
     */
    public function sampleRequested(string $fabricKey): array
    {
        return ['name' => 'sample_request', 'currency' => $this->baseCurrency->code(), 'value' => 0.0, 'items' => [['item_id' => $fabricKey, 'item_name' => $fabricKey, 'price' => 0.0, 'quantity' => 1]]];
    }

    /**
     * @return Event
     */
    public function purchase(Order $order): array
    {
        $items = [];

        foreach (DB::table('order_items as i')->leftJoin('products as p', 'p.id', '=', 'i.product_id')->where('i.order_id', $order->id)->orderBy('i.line_no')->get(['p.public_id', 'i.sku_snapshot', 'i.product_title_snapshot', 'i.quantity', 'i.unit_price_snapshot_minor']) as $row) {
            $items[] = ['item_id' => (string) ($row->public_id ?? $row->sku_snapshot), 'item_name' => (string) $row->product_title_snapshot, 'price' => $this->amount((int) $row->unit_price_snapshot_minor, $order->currency_exponent), 'quantity' => (int) $row->quantity];
        }

        return ['name' => 'purchase', 'currency' => $order->currency_code, 'value' => $this->amount($order->total_minor, $order->currency_exponent), 'items' => $items, 'transaction_id' => $order->order_number, 'event_id' => $order->public_id];
    }

    private function amount(int $minor, int $exponent): float
    {
        return round($minor / (10 ** $exponent), $exponent);
    }

    private function productName(?Product $product): string
    {
        return $product instanceof Product ? (string) ($product->translated('name', app()->getLocale()) ?? $product->public_id) : '';
    }
}
