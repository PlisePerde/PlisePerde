<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\User;
use App\Services\Localization\Locales;
use App\Services\Regions\BaseCurrency;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use stdClass;

/**
 * Accounting exports (T-3.8.04) as CSV or Excel: the orders of a date range, their VAT breakdown, the products and the members.
 * Rows are read lazily and written one by one, so a large range never sits in memory. Amounts are decimal text from integer minor
 * units; text that a spreadsheet would run as a formula is neutralised (CSV injection). Both formats are written from the same rows.
 */
final readonly class AccountingExport
{
    public const array DATASETS = ['orders', 'invoices', 'vat', 'refunds', 'products', 'customers'];

    /** Rows read and joined in one go. */
    private const int BATCH = 500;

    /** Datasets that carry personal data: they need `view_personal_data` on top of `export_data`. */
    public const array PERSONAL_DATASETS = ['customers'];

    public const string CSV = 'csv';

    public const array FORMATS = [self::CSV, AccountingSpreadsheet::EXTENSION];

    private const string CSV_CONTENT_TYPE = 'text/csv; charset=UTF-8';

    public function __construct(private GeneralSettings $general, private AccountingSpreadsheet $spreadsheet, private BaseCurrency $baseCurrency) {}

    public static function contentType(string $format): string
    {
        return $format === AccountingSpreadsheet::EXTENSION ? AccountingSpreadsheet::CONTENT_TYPE : self::CSV_CONTENT_TYPE;
    }

    public static function fileName(string $dataset, string $from, string $to, string $format): string
    {
        return 'accounting-'.$dataset.'-'.$from.'-'.$to.'.'.$format;
    }

    /**
     * Writes the export in the asked format to a file path or to `php://output`. The whole file is read in one transaction, so on
     * MySQL (REPEATABLE READ) every batch sees the same snapshot and the export can be reproduced (contract.md §7).
     */
    public function writeTo(string $target, string $format, string $dataset, CarbonImmutable $from, CarbonImmutable $to, bool $personal = false): void
    {
        if ($format === AccountingSpreadsheet::EXTENSION) {
            DB::transaction(fn () => $this->spreadsheet->write($target, $this->rows($dataset, $from, $to, $personal)));

            return;
        }

        $stream = fopen($target, 'wb');

        if ($stream === false) {
            throw new RuntimeException('The export target could not be opened.');
        }

        $this->write($stream, $dataset, $from, $to, $personal);
        fclose($stream);
    }

    /**
     * @return Generator<int, list<string>>
     */
    public function rows(string $dataset, CarbonImmutable $from, CarbonImmutable $to, bool $personal = false): Generator
    {
        $start = $from->shiftTimezone($this->general->timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($this->general->timezone)->endOfDay()->utc();

        yield from match ($dataset) {
            'invoices' => $this->invoiceRows($start, $end),
            'vat' => $this->vatRows($start, $end),
            'refunds' => $this->refundRows($start, $end),
            'products' => $this->productRows(),
            'customers' => $this->customerRows($start, $end),
            default => $this->orderRows($start, $end, $personal),
        };
    }

    /**
     * @param  resource  $stream
     */
    public function write(mixed $stream, string $dataset, CarbonImmutable $from, CarbonImmutable $to, bool $personal = false): void
    {
        CsvFile::begin($stream);

        DB::transaction(function () use ($stream, $dataset, $from, $to, $personal): void {
            foreach ($this->rows($dataset, $from, $to, $personal) as $row) {
                fputcsv($stream, $row, CsvFile::DELIMITER, '"', '');
            }
        });
    }

    /**
     * @return Generator<int, list<string>>
     */
    private function orderRows(CarbonImmutable $start, CarbonImmutable $end, bool $personal): Generator
    {
        $header = ['order_number', 'date', 'status', 'currency', 'subtotal', 'discount', 'shipping_net', 'cash_on_delivery_fee', 'tax', 'total', 'payment_method'];

        // The customer's name and e-mail are personal data (KVKK data minimisation): only a user with `view_personal_data` receives them.
        yield $personal ? [...$header, 'customer', 'email'] : $header;

        foreach (DB::table('orders')->whereBetween('created_at', [$start, $end])->orderBy('id')->lazyById(self::BATCH)->chunk(self::BATCH) as $chunk) {
            // The contacts of a whole batch come in one query, and only when the names may be written at all.
            $contacts = $personal ? DB::table('order_contacts')->whereIn('order_id', $chunk->pluck('id')->all())->orderByDesc('id')->get()->keyBy('order_id') : collect();

            foreach ($chunk as $order) {
                yield $this->orderRow($order, $personal, $contacts->get($order->id));
            }
        }
    }

    /**
     * @return list<string>
     */
    private function orderRow(stdClass $order, bool $personal, ?stdClass $contact): array
    {
        $exponent = (int) $order->currency_exponent;

        $row = [
            $this->text((string) $order->order_number), $this->localDate((string) $order->created_at), $this->text((string) $order->status), $this->text((string) $order->currency_code),
            $this->amount((int) $order->subtotal_minor, $exponent), $this->amount((int) $order->discount_minor, $exponent), $this->amount((int) $order->shipping_net_minor, $exponent),
            $this->amount((int) $order->cash_on_delivery_fee_minor, $exponent), $this->amount((int) $order->tax_minor, $exponent), $this->amount((int) $order->total_minor, $exponent),
            $this->text((string) $order->payment_method),
        ];

        return $personal ? [...$row, $contact instanceof stdClass ? $this->text(trim($contact->first_name.' '.$contact->last_name)) : '', $contact instanceof stdClass ? $this->text((string) $contact->email) : ''] : $row;
    }

    /**
     * Every invoice document of the orders of the range, with the document it cancels or returns; an order without any
     * document keeps one row marked "none", so nothing waiting for an invoice is overlooked (CH-03).
     *
     * @return Generator<int, list<string>>
     */
    private function invoiceRows(CarbonImmutable $start, CarbonImmutable $end): Generator
    {
        yield ['order_number', 'order_date', 'order_status', 'invoice_kind', 'document_type', 'document_number', 'invoice_status', 'issued_at', 'related_document_number', 'currency', 'total', 'tax'];

        foreach (DB::table('orders')->whereBetween('created_at', [$start, $end])->orderBy('id')->lazyById(self::BATCH)->chunk(self::BATCH) as $chunk) {
            $documents = DB::table('invoices as i')->leftJoin('invoices as r', 'r.id', '=', 'i.related_invoice_id')->whereIn('i.order_id', $chunk->pluck('id')->all())
                ->orderBy('i.id')->get(['i.*', 'r.document_number as related_number'])->groupBy('order_id');

            foreach ($chunk as $order) {
                $order = [$this->text((string) $order->order_number), $this->localDate((string) $order->created_at), $this->text((string) $order->status), (int) $order->id, (string) $order->currency_code, (int) $order->currency_exponent];
                [$number, $date, $status, $id, $currency, $exponent] = $order;
                $found = $documents->get($id);

                if ($found === null) {
                    yield [$number, $date, $status, '', '', '', 'none', '', '', $this->text($currency), '', ''];

                    continue;
                }

                foreach ($found as $document) {
                    yield [
                        $number, $date, $status, $this->text((string) $document->kind), $this->text((string) $document->document_type), $this->text((string) ($document->document_number ?? '')),
                        $this->text((string) $document->status), $document->issued_at === null ? '' : $this->localDate((string) $document->issued_at), $this->text((string) ($document->related_number ?? '')),
                        $this->text((string) $document->currency_code), $this->amount((int) $document->total_minor, $exponent), $this->amount((int) $document->tax_minor, $exponent),
                    ];
                }
            }
        }
    }

    /**
     * Every product with its status and its variants' SKUs, whatever the date range.
     *
     * @return Generator<int, list<string>>
     */
    private function productRows(): Generator
    {
        yield ['product_id', 'type', 'status', 'name', 'sku', 'variant_status', 'base_price'];

        $exponent = $this->baseCurrency->exponent();
        $defaultLocale = app(Locales::class)->default()->code;

        foreach (DB::table('products')->orderBy('id')->lazyById(self::BATCH)->chunk(self::BATCH) as $chunk) {
            $ids = $chunk->pluck('id')->all();
            // Names and variants of a whole batch in two queries; the default language's name wins, else the oldest one.
            $names = DB::table('product_translations')->whereIn('product_id', $ids)->orderByRaw('locale = ? desc', [$defaultLocale])->orderBy('id')->get(['product_id', 'name'])->groupBy('product_id');
            $allVariants = DB::table('product_variants')->whereIn('product_id', $ids)->orderBy('sort_order')->orderBy('id')->get()->groupBy('product_id');

            foreach ($chunk as $product) {
                $name = (string) ($names->get($product->id)?->first()->name ?? '');
                $variants = $allVariants->get($product->id) ?? collect();

                if ($variants->isEmpty()) {
                    yield [$this->text((string) $product->public_id), $this->text((string) $product->type), $this->text((string) $product->status), $this->text($name), '', '', ''];
                }

                foreach ($variants as $variant) {
                    yield [$this->text((string) $product->public_id), $this->text((string) $product->type), $this->text((string) $product->status), $this->text($name), $this->text((string) $variant->sku_key), $this->text((string) $variant->status), $this->amount((int) $variant->base_price_minor, $exponent)];
                }
            }
        }
    }

    /**
     * Members who registered in the range, with contact data (personal data; the page checks `view_personal_data`).
     *
     * @return Generator<int, list<string>>
     */
    private function customerRows(CarbonImmutable $start, CarbonImmutable $end): Generator
    {
        yield ['member_public_id', 'registered', 'name', 'email', 'phone', 'status', 'orders'];

        $staff = static fn ($query) => $query->select(DB::raw(1))->from('model_has_roles')->whereColumn('model_has_roles.model_id', 'users.id')->where('model_has_roles.model_type', (new User)->getMorphClass());
        $lastId = 0;

        // Members come in batches of 500 with one grouped order count per batch, never one count query per member.
        while (($users = DB::table('users')->whereBetween('created_at', [$start, $end])->whereNotExists($staff)->where('id', '>', $lastId)->orderBy('id')->limit(500)->get())->isNotEmpty()) {
            $orders = DB::table('orders')->whereIn('user_id', $users->pluck('id'))->selectRaw('user_id, COUNT(*) AS order_count')->groupBy('user_id')->pluck('order_count', 'user_id');

            foreach ($users as $user) {
                yield [
                    $this->text((string) $user->public_id), $this->localDate((string) $user->created_at), $this->text(trim((string) $user->name)), $this->text((string) $user->email), $this->text((string) ($user->phone ?? '')),
                    $this->text((string) ($user->status ?? 'active')), (string) ($orders[$user->id] ?? 0),
                ];
                $lastId = (int) $user->id;
            }
        }
    }

    /**
     * @return Generator<int, list<string>>
     */
    private function vatRows(CarbonImmutable $start, CarbonImmutable $end): Generator
    {
        // Every order of the range is listed with its status, so cancelled and unpaid orders are told apart, never silently counted.
        yield ['order_number', 'date', 'currency', 'source', 'tax_code', 'rate_percent', 'taxable', 'tax', 'status'];

        foreach (DB::table('orders')->whereBetween('created_at', [$start, $end])->orderBy('id')->lazyById(self::BATCH)->chunk(self::BATCH) as $chunk) {
            $ids = $chunk->pluck('id')->all();
            $itemLines = DB::table('order_item_tax_lines')->whereIn('order_id', $ids)->orderBy('id')->get()->groupBy('order_id');
            $shippingLines = DB::table('order_shipping_tax_lines')->whereIn('order_id', $ids)->orderBy('id')->get()->groupBy('order_id');

            foreach ($chunk as $order) {
                $exponent = (int) $order->currency_exponent;

                foreach (['items' => $itemLines, 'shipping' => $shippingLines] as $source => $grouped) {
                    foreach ($grouped->get($order->id) ?? [] as $line) {
                        yield [
                            $this->text((string) $order->order_number), $this->localDate((string) $order->created_at), $this->text((string) $order->currency_code), $source, $this->text((string) $line->tax_code),
                            $this->percent((int) $line->rate_numerator, (int) $line->rate_denominator), $this->amount((int) $line->taxable_minor, $exponent), $this->amount((int) $line->tax_minor, $exponent), $this->text((string) $order->status),
                        ];
                    }
                }
            }
        }
    }

    /**
     * The refunds recorded in the range with the figures stored on them: the amount, the VAT of the refunded lines and the
     * shipping part with its VAT. The status of the payment operation says whether the money has left.
     *
     * @return Generator<int, list<string>>
     */
    private function refundRows(CarbonImmutable $start, CarbonImmutable $end): Generator
    {
        yield ['refund_id', 'date', 'order_number', 'currency', 'amount', 'items_tax', 'shipping_refund', 'shipping_tax', 'reason', 'method', 'status', 'bank_reference'];

        $query = DB::table('refunds as r')->join('orders as o', 'o.id', '=', 'r.order_id')->join('payment_operations as p', 'p.id', '=', 'r.refund_operation_id')
            ->whereBetween('r.created_at', [$start, $end])
            ->select(['r.id', 'r.public_id', 'r.created_at', 'r.currency_code', 'r.amount_minor', 'r.shipping_refund_minor', 'r.shipping_tax_refund_minor', 'r.reason_code', 'r.method', 'r.bank_reference', 'o.order_number', 'o.currency_exponent', 'p.status as operation_status'])
            ->orderBy('r.id');

        foreach ($query->lazyById(self::BATCH, 'r.id', 'id')->chunk(self::BATCH) as $chunk) {
            $itemTax = DB::table('refund_items')->whereIn('refund_id', $chunk->pluck('id')->all())->groupBy('refund_id')->selectRaw('refund_id, SUM(tax_minor) AS tax')->pluck('tax', 'refund_id');

            foreach ($chunk as $refund) {
                $exponent = (int) $refund->currency_exponent;
                yield [
                    $this->text((string) $refund->public_id), $this->localDate((string) $refund->created_at), $this->text((string) $refund->order_number), $this->text((string) $refund->currency_code),
                    $this->amount((int) $refund->amount_minor, $exponent), $this->amount((int) ($itemTax[$refund->id] ?? 0), $exponent),
                    $this->amount((int) $refund->shipping_refund_minor, $exponent), $this->amount((int) $refund->shipping_tax_refund_minor, $exponent),
                    $this->text((string) $refund->reason_code), $this->text((string) $refund->method), $this->text((string) $refund->operation_status), $this->text((string) ($refund->bank_reference ?? '')),
                ];
            }
        }
    }

    private function amount(int $minor, int $exponent): string
    {
        $sign = $minor < 0 ? '-' : '';
        $absolute = abs($minor);
        $divisor = 10 ** $exponent;

        return $exponent === 0 ? $sign.$absolute : $sign.intdiv($absolute, $divisor).'.'.str_pad((string) ($absolute % $divisor), $exponent, '0', STR_PAD_LEFT);
    }

    private function percent(int $numerator, int $denominator): string
    {
        if ($denominator === 0) {
            return '';
        }

        // Hundredths of a percent in whole numbers, rounded half up; no floating point.
        $hundredths = intdiv($numerator * 10_000 * 2 + $denominator, 2 * $denominator);
        $text = intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);

        return rtrim(rtrim($text, '0'), '.');
    }

    private function localDate(string $utc): string
    {
        return CarbonImmutable::parse($utc, 'UTC')->setTimezone($this->general->timezone)->format('Y-m-d H:i:s');
    }

    private function text(string $value): string
    {
        return SpreadsheetText::safe($value);
    }
}
