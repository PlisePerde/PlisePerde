<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\ImportChargesPayer;
use App\Enums\OrderAddressKind;
use App\Models\Option;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Messaging\WhatsAppChatLink;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Locale;
use stdClass;

/**
 * What the order page shows in every state (orders.md §3): date, the lines with size and choices, the amount breakdown with the
 * tax, the way of payment, both addresses line by line, the shop's contact channels and the stored copies of the accepted legal
 * texts. Everything is read from the order's own snapshot, so later catalog changes never rewrite it (SPR-10).
 */
final readonly class OrderPageSummary
{
    public function __construct(private MoneyFormatter $money, private ContactSettings $contact, private GeneralSettings $general, private WhatsAppChatLink $chat, private SizeFormatter $sizes) {}

    /**
     * @return array{date: string, lines: list<array{name: string, variant: string|null, size: string|null, choices: list<string>, quantity: int, total: string}>, totals: list<array{key: string, amount: string, tone?: string}>, payment_method: string, addresses: list<array{kind: string, lines: list<string>}>, contacts: list<array{key: string, label: string, url: string}>, documents: bool, import_charges: string|null}
     */
    public function for(Order $order): array
    {
        return [
            'date' => (string) $order->created_at?->timezone($this->general->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('LL'),
            'lines' => $this->lines($order),
            'totals' => $this->totals($order),
            'payment_method' => (string) __('order_page.summary.payment_methods.'.($order->payment_method->isCard() ? 'card' : $order->payment_method->value)),
            'addresses' => $this->addresses($order),
            'contacts' => $this->contacts(),
            'documents' => $this->hasDocuments($order),
            'import_charges' => app(ImportCharges::class)->notice(ImportChargesPayer::tryFrom((string) $order->import_charges_payer), app()->getLocale()),
        ];
    }

    /**
     * @return list<array{name: string, variant: string|null, size: string|null, choices: list<string>, quantity: int, total: string}>
     */
    private function lines(Order $order): array
    {
        $items = DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get();
        $options = Option::query()->with(['translations', 'group.translations'])
            ->whereIn('id', $items->flatMap(static fn (stdClass $item): array => array_column((array) json_decode((string) ($item->options_snapshot ?? '[]'), true), 'option_id'))->unique()->all())
            ->get()->keyBy('id');
        $locale = app()->getLocale();

        return array_values($items->map(function (stdClass $item) use ($order, $options, $locale): array {
            $choices = [];

            foreach (array_column((array) json_decode((string) ($item->options_snapshot ?? '[]'), true), 'option_id') as $id) {
                $option = $options->get((int) $id);

                if ($option instanceof Option) {
                    $choices[] = trim(($option->group?->translatedOrDefault('name', $locale) ?? $option->group?->code_key).': '.($option->translatedOrDefault('name', $locale) ?? $option->value_key));
                }
            }

            return [
                'name' => (string) $item->product_title_snapshot,
                'variant' => $item->variant_title_snapshot === null ? null : (string) $item->variant_title_snapshot,
                'size' => $item->width_mm === null ? null : $this->sizes->centimetreSize((int) $item->width_mm, (int) $item->height_mm, $locale),
                'choices' => $choices,
                'quantity' => (int) $item->quantity,
                'total' => $this->amount($order, (int) $item->total_minor),
            ];
        })->all());
    }

    /**
     * The rows of OrderTotalRows in the page's words. A parcel that ships at no charge still gets its shipping row, worded as free,
     * so the buyer reads that the delivery costs nothing instead of missing a line.
     *
     * @return list<array{key: string, amount: string, tone?: string}>
     */
    private function totals(Order $order): array
    {
        $totals = [];

        foreach (app(OrderTotalRows::class)->for($order) as $row) {
            if ($row['key'] === 'tax' && $order->getAttribute('carrier_code') !== null && ! in_array('shipping', array_column($totals, 'key'), true)) {
                array_splice($totals, $this->afterAmounts($totals), 0, [['key' => 'shipping', 'amount' => (string) __('store.checkout.free_shipping'), 'tone' => 'success']]);
            }

            $totals[] = ['key' => $row['key'], 'amount' => $this->amount($order, $row['minor'])];
        }

        return $totals;
    }

    /**
     * Where a shipping row goes: after the subtotal and the discount, before any fee.
     *
     * @param  list<array{key: string, amount: string, tone?: string}>  $totals
     */
    private function afterAmounts(array $totals): int
    {
        return count(array_filter($totals, static fn (array $row): bool => in_array($row['key'], ['subtotal', 'discount'], true)));
    }

    /**
     * Each address as the lines of an envelope: the name, the street lines, the district and province with the postal code, and
     * the country by its name in the page's language.
     *
     * @return list<array{kind: string, lines: list<string>}>
     */
    private function addresses(Order $order): array
    {
        $delivery = app(DeliveryAddress::class)->of($order->id);
        $locale = app()->getLocale();

        $addresses = array_values(collect([$delivery, DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Billing->value)->first()])
            ->filter()
            ->map(static fn (stdClass $address): array => [
                'kind' => (string) $address->kind,
                'lines' => array_values(array_filter(array_map(static fn (mixed $part): string => is_string($part) ? trim($part) : '', [
                    $address->company_name ?? trim($address->first_name.' '.$address->last_name),
                    $address->address_line1, $address->address_line2, $address->neighbourhood_name,
                    trim($address->postal_code.' '.implode(' / ', array_filter([(string) $address->district_name, (string) $address->province_name], static fn (string $part): bool => trim($part) !== ''))),
                    $address->country_code === null ? null : Locale::getDisplayRegion('-'.$address->country_code, $locale),
                ]), static fn (string $line): bool => $line !== '')),
            ])->all());

        // A billing address the buyer did not change reads once, under one label for both.
        if (count($addresses) === 2 && $addresses[0]['lines'] === $addresses[1]['lines']) {
            return [['kind' => 'shipping_billing', 'lines' => $addresses[0]['lines']]];
        }

        return $addresses;
    }

    /**
     * @return list<array{key: string, label: string, url: string}>
     */
    private function contacts(): array
    {
        $contacts = [];

        if ($this->contact->phone_e164 !== '') {
            $contacts[] = ['key' => 'phone', 'label' => $this->contact->phone_display !== '' ? $this->contact->phone_display : $this->contact->phone_e164, 'url' => 'tel:'.$this->contact->phone_e164];
        }

        if ($this->chat->canOpen($this->contact->whatsapp_e164)) {
            $contacts[] = ['key' => 'whatsapp', 'label' => 'WhatsApp', 'url' => $this->chat->to($this->contact->whatsapp_e164)];
        }

        if ($this->contact->email !== '') {
            $contacts[] = ['key' => 'email', 'label' => $this->contact->email, 'url' => 'mailto:'.$this->contact->email];
        }

        return $contacts;
    }

    private function hasDocuments(Order $order): bool
    {
        return DB::table('order_legal_acceptances')->where('order_id', $order->id)->whereNotNull('rendered_html')->exists();
    }

    private function amount(Order $order, int $minor): string
    {
        return $this->money->format(Money::ofMinor($minor, $order->currency_code, $order->currency_exponent), app()->getLocale());
    }
}
