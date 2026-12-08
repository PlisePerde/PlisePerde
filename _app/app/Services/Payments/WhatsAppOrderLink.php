<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Cart;
use App\Models\Option;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Audit\AuditLogger;
use App\Services\Catalog\DimensionParser;
use App\Services\Localization\Locales;
use App\Services\Localization\MoneyFormatter;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Pricing\PriceDisplay;
use App\Settings\ContactSettings;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * "Order via WhatsApp" for zones without domestic payment methods (ODM-41, ODM-42, Q-53): a `wa.me` link whose message lists the
 * cart. Starting it writes a record in the audit log (cart, total, line count) so the shop sees every such request; it creates no
 * order and reserves no stock. The shop follows the request up itself; no staff screen turns a cart into an order (CK-009).
 */
final readonly class WhatsAppOrderLink
{
    public function __construct(
        private PaymentSettings $payments,
        private ContactSettings $contact,
        private MoneyFormatter $money,
        private Locales $locales,
        private AuditLogger $audit,
        private WhatsAppChatLink $chat,
        private DimensionParser $dimensions,
        private PriceDisplay $display,
    ) {}

    public function isAvailable(Cart $cart): bool
    {
        return $this->payments->whatsapp_order_enabled
            && preg_replace('/\D+/', '', $this->contact->whatsapp_e164) !== ''
            && ! app(DomesticZones::class)->isDomestic($cart->zone_id)
            && DB::table('cart_items')->where('cart_id', $cart->id)->exists();
    }

    /**
     * The link for the cart, or null when the action is not offered. Pure: nothing is recorded.
     */
    public function for(Cart $cart): ?string
    {
        if (! $this->isAvailable($cart)) {
            return null;
        }

        return $this->chat->to($this->contact->whatsapp_e164, $this->message($cart));
    }

    /**
     * Records that the customer started a WhatsApp order and returns the link.
     */
    public function start(Cart $cart): ?string
    {
        $link = $this->for($cart);

        if ($link === null) {
            return null;
        }

        $this->audit->record('order', 'whatsapp_order_started', 'WhatsApp order started', [
            'cart' => $cart->public_id,
            'currency' => $this->display->currencyCode($this->display->zone($cart)),
            'total_minor' => $this->totalMinor($cart),
            'lines' => DB::table('cart_items')->where('cart_id', $cart->id)->count(),
        ], $cart);

        return $link;
    }

    private function message(Cart $cart): string
    {
        $locale = $this->locales->default()->code;
        $zone = $this->display->zone($cart);
        $lines = [__('whatsapp_order.greeting', [], $locale), __('whatsapp_order.cart', ['id' => $cart->public_id], $locale)];
        $items = DB::table('cart_items as i')
            ->leftJoin('product_translations as t', static function ($join) use ($locale): void {
                $join->on('t.product_id', '=', 'i.product_id')->where('t.locale', '=', $locale);
            })
            ->where('i.cart_id', $cart->id)->orderBy('i.id')
            // A product with no text in the shop language still gets its line, named in whichever language it has, so the lines and the total agree.
            ->selectRaw('coalesce(t.name, (select x.name from product_translations as x where x.product_id = i.product_id order by x.id limit 1)) as name, i.width_mm, i.height_mm, i.quantity, i.product_id, i.quoted_unit_price_minor, i.quoted_entered_unit_minor, i.configuration')
            ->get();
        $products = Product::query()->whereIn('id', $items->pluck('product_id')->all())->get()->keyBy('id');
        $choices = $this->choiceLabels($items->map(static fn (object $item): array => self::optionIds($item))->all(), $locale);

        foreach ($items->values() as $number => $item) {
            $size = $item->width_mm === null ? '' : ' — '.$this->dimensions->toCentimetreText((int) $item->width_mm).' × '.$this->dimensions->toCentimetreText((int) $item->height_mm).' cm';
            $price = $item->quoted_unit_price_minor === null ? '' : ' — '.$this->format($this->lineMinor($item, $products->get($item->product_id), $zone), $zone, $locale);
            $chosen = array_values(array_intersect_key($choices, array_flip(self::optionIds($item))));
            $selected = $chosen === [] ? '' : ' — '.implode(', ', $chosen);
            $lines[] = ($number + 1).') '.$item->name.$size.$selected.' — '.__('whatsapp_order.quantity', ['count' => (int) $item->quantity], $locale).$price;
        }

        $lines[] = __('whatsapp_order.total', ['amount' => $this->format($this->totalMinor($cart), $zone, $locale)], $locale);

        return implode("\n", $lines);
    }

    /**
     * @return list<int> the option ids the line was configured with
     */
    private static function optionIds(object $item): array
    {
        $configuration = json_decode((string) ($item->configuration ?? '[]'), true);

        return array_values(array_map(intval(...), is_array($configuration) ? (array) ($configuration['options'] ?? []) : []));
    }

    /**
     * "Group: value" of every chosen option, in the shop language (ODM-41: colour, motor, profile …).
     *
     * @param  array<int, list<int>>  $perLine
     * @return array<int, string> option id => label
     */
    private function choiceLabels(array $perLine, string $locale): array
    {
        $ids = array_values(array_unique(array_merge([], ...array_values($perLine))));

        return $ids === [] ? [] : Option::query()->with(['translations', 'group.translations'])->whereIn('id', $ids)->get()
            ->mapWithKeys(static fn (Option $option): array => [$option->id => trim(($option->group?->translatedOrDefault('name', $locale) ?? $option->group?->code_key).': '.($option->translatedOrDefault('name', $locale) ?? $option->value_key))])
            ->all();
    }

    /**
     * The total as the cart page shows it: every line in the zone's currency with the VAT the zone prints, not the net base amounts.
     */
    private function totalMinor(Cart $cart): int
    {
        $zone = $this->display->zone($cart);
        $products = Product::query()->whereIn('id', DB::table('cart_items')->where('cart_id', $cart->id)->pluck('product_id')->all())->get()->keyBy('id');

        return (int) DB::table('cart_items')->where('cart_id', $cart->id)->get(['product_id', 'quantity', 'quoted_unit_price_minor', 'quoted_entered_unit_minor'])
            ->sum(fn (stdClass $item): int => $this->lineMinor($item, $products->get($item->product_id), $zone));
    }

    private function lineMinor(stdClass $item, ?Product $product, ?Zone $zone): int
    {
        if ($item->quoted_unit_price_minor === null || ! $product instanceof Product) {
            return 0;
        }

        $entered = $item->quoted_entered_unit_minor === null ? null : (int) $item->quoted_entered_unit_minor;

        return $this->display->shown((int) $item->quoted_unit_price_minor, $product, $zone, $entered) * (int) $item->quantity;
    }

    private function format(int $minor, ?Zone $zone, string $locale): string
    {
        return $this->money->format($this->display->money($minor, $zone), $locale);
    }
}
