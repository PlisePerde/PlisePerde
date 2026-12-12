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
use stdClass;

/**
 * What the order page shows in every state (orders.md §3): date, the lines with size and choices, the amount breakdown with the
 * tax, both addresses, the shop's contact channels and the stored copies of the accepted legal texts. Everything is read from
 * the order's own snapshot, so later catalog changes never rewrite it (SPR-10).
 */
final readonly class OrderPageSummary
{
    public function __construct(private MoneyFormatter $money, private ContactSettings $contact, private GeneralSettings $general, private WhatsAppChatLink $chat, private SizeFormatter $sizes) {}

    /**
     * @return array{date: string, lines: list<array{name: string, variant: string|null, size: string|null, choices: list<string>, quantity: int, total: string}>, totals: list<array{key: string, amount: string}>, addresses: list<array{kind: string, text: string}>, contacts: list<array{key: string, label: string, url: string}>, documents: bool, import_charges: string|null}
     */
    public function for(Order $order): array
    {
        return [
            'date' => (string) $order->created_at?->timezone($this->general->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('LL'),
            'lines' => $this->lines($order),
            'totals' => $this->totals($order),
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
     * @return list<array{key: string, amount: string}>
     */
    private function totals(Order $order): array
    {
        return array_map(fn (array $row): array => ['key' => $row['key'], 'amount' => $this->amount($order, $row['minor'])], app(OrderTotalRows::class)->for($order));
    }

    /**
     * @return list<array{kind: string, text: string}>
     */
    private function addresses(Order $order): array
    {
        $delivery = app(DeliveryAddress::class)->of($order->id);

        return array_values(collect([$delivery, DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Billing->value)->first()])
            ->filter()
            ->map(static fn (stdClass $address): array => [
                'kind' => (string) $address->kind,
                'text' => implode(', ', array_filter([
                    $address->company_name ?? trim($address->first_name.' '.$address->last_name),
                    $address->address_line1, $address->address_line2, $address->neighbourhood_name,
                    trim($address->postal_code.' '.$address->district_name.' / '.$address->province_name), $address->country_code,
                ], static fn (mixed $part): bool => is_string($part) && trim($part) !== '')),
            ])->all());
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
