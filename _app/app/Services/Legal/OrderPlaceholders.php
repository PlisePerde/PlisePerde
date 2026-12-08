<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Data\Legal\LegalOrderFacts;
use App\Enums\TaxMode;
use App\Models\Order;
use App\Services\Checkout\GrossAmounts;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Orders\LineOptions;
use App\Settings\GeneralSettings;
use App\Settings\LegalSettings;
use App\Settings\ReturnSettings;
use App\Settings\TaxSettings;
use App\ValueObjects\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use stdClass;

/**
 * The buyer and order values of a legal text (YSL-19, MSF-01, MSF-13), in the order's own language (YSL-23). Values are plain
 * text; they are escaped once, when the copy is turned into HTML.
 */
final readonly class OrderPlaceholders
{
    public function __construct(private MoneyFormatter $formatter, private GeneralSettings $general, private ReturnSettings $returns, private LegalSettings $legal, private StoredOrderFacts $stored, private TaxSettings $tax, private SizeFormatter $sizes, private LineOptions $lineOptions, private PhoneNormalizer $phones) {}

    /**
     * @return array<string, string> placeholder token (with braces) => plain-text value
     */
    public function values(Order $order): array
    {
        return $this->valuesOf($this->stored->read($order));
    }

    /**
     * The one filling path of a stored order and of the order about to be placed (MSF-02).
     *
     * @return array<string, string> placeholder token (with braces) => plain-text value
     */
    public function valuesOf(LegalOrderFacts $facts): array
    {
        $locale = $facts->locale;
        $contact = $facts->contact;
        $money = fn (int $minor): string => $this->formatter->format(Money::ofMinor($minor, $facts->currencyCode, $facts->currencyExponent), $locale);

        return [
            '{buyer.name}' => $contact instanceof stdClass ? trim($contact->first_name.' '.$contact->last_name) : '',
            '{buyer.address}' => $facts->shipping instanceof stdClass ? $this->address($facts->shipping) : '',
            '{buyer.phone}' => $this->phone((string) ($contact->phone ?? '')),
            '{buyer.email}' => (string) ($contact->email ?? ''),
            '{buyer.invoice_details}' => $facts->billing instanceof stdClass ? $this->invoiceDetails($facts->billing) : '',
            '{order.number}' => $facts->orderNumber,
            '{order.date}' => $facts->placedAt->copy()->timezone($this->general->timezone)->settings(['locale' => $locale])->isoFormat('LL'),
            '{order.lines}' => $facts->lines->map(fn (stdClass $item): string => $this->line($item, $money, $locale))->implode("\n"),
            // Every amount is shown with tax, so the printed lines add up to the printed total (MSF-01, MSF-23).
            '{order.subtotal}' => $money((int) $facts->lines->sum(fn (stdClass $item): int => (int) $item->total_minor + $this->grossDiscount($item))),
            '{order.vat_breakdown}' => implode("\n", array_filter([$this->vat($facts->taxLines, $money, $locale), $this->vatNotice($facts->taxMode, $locale)])),
            '{order.shipping}' => $money($facts->shippingNetMinor + $facts->shippingTaxMinor),
            '{order.services}' => $this->services($facts, $money, $locale),
            // Lines whose fee is not charged are left out of the text (LegalPlaceholders::OPTIONAL).
            '{order.cod_fee}' => $facts->codFeeMinor > 0 ? $money($facts->codFeeMinor) : '',
            '{order.discount}' => $money((int) $facts->lines->sum(fn (stdClass $item): int => $this->grossDiscount($item))),
            '{order.total}' => $money($facts->totalMinor),
            '{order.payment_method}' => (string) __('legal_copy.payment.'.$facts->paymentMethod->value, [], $locale),
            '{order.delivery_estimate}' => $this->delivery($facts, $locale),
            '{withdrawal.notice}' => $this->notice($facts->lines, $locale),
        ];
    }

    private function address(stdClass $row): string
    {
        return implode(', ', array_filter([$row->address_line1, $row->address_line2, $row->neighbourhood_name, $row->district_name.' / '.$row->province_name, $row->postal_code]));
    }

    private function invoiceDetails(stdClass $row): string
    {
        $name = filled($row->company_name) ? $row->company_name : trim($row->first_name.' '.$row->last_name);
        $tax = $row->tax_number === null ? '' : ' ('.$row->tax_office.' '.$row->tax_number.')';

        return $name.$tax.', '.$this->address($row);
    }

    private function line(stdClass $item, \Closure $money, string $locale): string
    {
        $size = $item->width_mm === null ? '' : ' · '.$this->sizes->documentSize((int) $item->width_mm, (int) $item->height_mm, $locale);
        $state = (bool) $item->is_withdrawal_exempt ? __('legal_copy.line.exempt', [], $locale) : __('legal_copy.line.withdrawable', [], $locale);
        // The names copied onto the line in the order language: variant first, then every chosen option (MSF-01, YSL-19, DOK-13).
        $choices = implode(' · ', $this->lineOptions->labels($item));
        $gross = (int) $item->total_minor;
        $unit = intdiv($gross + $this->grossDiscount($item) + intdiv((int) $item->quantity, 2), max(1, (int) $item->quantity));

        return implode(' · ', array_filter([
            $item->line_no.'. '.$item->product_title_snapshot.$size,
            $choices,
            (string) __('legal_copy.line.quantity', ['count' => $item->quantity], $locale),
            (string) __('legal_copy.line.unit_price', ['amount' => $money($unit)], $locale),
            $this->grossDiscount($item) > 0 ? (string) __('legal_copy.line.discount', ['amount' => $money($this->grossDiscount($item))], $locale) : '',
            (string) __('legal_copy.line.total', ['amount' => $money($gross)], $locale),
            (string) $state,
        ]));
    }

    /**
     * The line's reduction with the tax it would have carried, in the same proportion as the line's own tax.
     */
    private function grossDiscount(stdClass $item): int
    {
        return GrossAmounts::reduction((int) ($item->discount_minor ?? 0), (int) ($item->net_minor ?? 0), (int) ($item->tax_minor ?? 0));
    }

    /**
     * The measurement and installation lines are already inside the subtotal; the text says so, so they are not added twice.
     */
    private function services(LegalOrderFacts $facts, \Closure $money, string $locale): string
    {
        $amount = (int) $facts->lines->where('item_kind', 'service')->sum('total_minor');

        return $amount > 0 ? (string) __('legal_copy.services_included', ['amount' => $money($amount)], $locale) : '';
    }

    /**
     * @param  Collection<int, stdClass>  $taxLines
     */
    private function vat(Collection $taxLines, \Closure $money, string $locale): string
    {
        $rows = $taxLines->groupBy(static fn (stdClass $row): string => $row->rate_numerator.'/'.$row->rate_denominator);

        return $rows->map(static function (Collection $group) use ($money, $locale): string {
            $rate = $group->first();
            $percent = $rate instanceof stdClass ? ((int) $rate->rate_numerator / (int) $rate->rate_denominator) * 100 : 0;

            return Number::percentage($percent, maxPrecision: 2, locale: $locale).': '.$money((int) $group->sum('tax_minor'));
        })->implode("\n");
    }

    /**
     * The same VAT words the shop prints beside its prices (BLG-29, TCB-09); the order total always includes the VAT charged.
     */
    private function vatNotice(string $taxMode, string $locale): ?string
    {
        if (! $this->tax->show_vat_notice) {
            return null;
        }

        return (string) __(match ($taxMode) {
            TaxMode::Exempt->value => 'store.tax.excluded',
            TaxMode::Custom->value => 'store.tax.included',
            default => 'store.tax.included_all',
        }, [], $locale);
    }

    /**
     * One notice per line kind, so a mixed cart says which lines carry the withdrawal right and which do not (MSF-13, MSF-16).
     *
     * @param  Collection<int, stdClass>  $items
     */
    private function notice(Collection $items, string $locale): string
    {
        $lines = [];
        $exempt = $items->filter(static fn (stdClass $item): bool => (bool) $item->is_withdrawal_exempt);
        $standard = $items->filter(static fn (stdClass $item): bool => ! (bool) $item->is_withdrawal_exempt && $item->item_kind !== 'service');

        if ($exempt->isNotEmpty()) {
            $lines[] = __('legal_copy.notice.exempt', ['lines' => $exempt->pluck('line_no')->implode(', ')], $locale);
        }

        if ($standard->isNotEmpty()) {
            $days = $this->returns->withdrawal_days;
            $lines[] = $days === null
                ? __('legal_copy.notice.standard_no_days', ['lines' => $standard->pluck('line_no')->implode(', ')], $locale)
                : trans_choice('legal_copy.notice.standard', $days, ['lines' => $standard->pluck('line_no')->implode(', '), 'days' => $days], $locale);
        }

        return implode("\n", $lines);
    }

    /**
     * The promised date; when it lies beyond the longest time to fulfil an order the text says so, so the buyer is told before agreeing (Q-84, 2011/83/EU art. 18).
     */
    private function delivery(LegalOrderFacts $facts, string $locale): string
    {
        // Without an estimate the contract still names the longest time to deliver, never an empty line (MSF-26).
        if ($facts->promisedDeliveryDate === null) {
            return trans_choice('legal_copy.delivery.within', $this->legal->max_performance_days, ['days' => $this->legal->max_performance_days], $locale);
        }

        $date = Carbon::parse($facts->promisedDeliveryDate);
        $text = $date->copy()->settings(['locale' => $locale])->isoFormat('LL');

        return app(LateDelivery::class)->exceeds($date, $facts->placedAt) ? $text.' '.trans_choice('legal_copy.delivery.exceeds', $this->legal->max_performance_days, ['days' => $this->legal->max_performance_days], $locale) : $text;
    }

    /**
     * The legal texts print every telephone number the same way, as the E.164 the seller line uses (TD-146); a number that does not
     * parse is printed as the buyer typed it, never dropped.
     */
    private function phone(string $stored): string
    {
        return $this->phones->toE164($stored) ?? $stored;
    }
}
