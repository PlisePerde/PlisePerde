<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Models\Invoice;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The date written on a document that was cut outside the shop: a day of the shop's calendar, never before the order it
 * belongs to and never in the future.
 */
final readonly class ManualInvoiceDate
{
    private const int MIDDAY = 12;

    public function __construct(private GeneralSettings $general) {}

    public function earliest(Invoice $invoice): ?string
    {
        $placed = DB::table('orders')->where('id', $invoice->order_id)->value('placed_at') ?? DB::table('orders')->where('id', $invoice->order_id)->value('created_at');

        return $placed === null ? null : CarbonImmutable::parse((string) $placed, 'UTC')->setTimezone($this->general->timezone)->toDateString();
    }

    /**
     * The stored moment of a document date: midday of that day, so no time zone shifts it into a neighbouring day; today's
     * document never lies in the future.
     */
    public function moment(string $date): CarbonImmutable
    {
        $midday = CarbonImmutable::parse(substr($date, 0, 10), $this->general->timezone)->setTime(self::MIDDAY, 0);

        return $midday->isFuture() ? CarbonImmutable::now() : $midday->utc();
    }
}
