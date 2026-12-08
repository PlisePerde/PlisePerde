<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Enums\OrderStatus;
use App\Services\Privacy\Retention\PeriodStep;
use App\Services\Privacy\Retention\RetentionPeriods;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The buyer's contact and address copy of a finished order, once the statutory period that starts at the end of that year is
 * over (data-retention.md §4.2, KVG-20b, YSL-16). Amounts, lines, taxes and document numbers stay unchanged (RET-07).
 */
final class OrderContactStep extends PeriodStep
{
    public const string ANONYMOUS_FIRST_NAME = 'Anonim';

    /** Replaces required fields that are no name: a company billing address must keep a company name and a tax number (CHECK). */
    public const string MASK = '-';

    public function __construct(RetentionPeriods $periods, private readonly GeneralSettings $general)
    {
        parent::__construct($periods);
    }

    public function key(): string
    {
        return 'order_contacts';
    }

    public function cutoff(): CarbonImmutable
    {
        // The period runs from the end of the year the order closed in, in the shop's own time zone.
        return CarbonImmutable::now($this->general->timezone)->startOfYear()->subYears($this->periods->get($this->setting()))->utc();
    }

    protected function setting(): string
    {
        return 'order_personal_data_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('orders')->whereNull('anonymized_at')->whereIn('status', OrderStatus::finalValues())
            ->whereRaw('coalesce(completed_at, cancelled_at, created_at) < ?', [$cutoff->toDateTimeString()]);
    }

    protected function endBatch(array $ids): void
    {
        $copies = DB::table('order_legal_acceptances')->whereIn('order_id', $ids)->whereNotNull('rendered_pdf_path')->pluck('rendered_pdf_path')->all();

        DB::transaction(function () use ($ids): void {
            $now = now();
            DB::table('order_contacts')->whereIn('order_id', $ids)->update(['email' => null, 'phone' => null, 'first_name' => self::ANONYMOUS_FIRST_NAME, 'last_name' => '', 'anonymized_at' => $now]);
            DB::table('order_addresses')->whereIn('order_id', $ids)->update([
                'first_name' => self::ANONYMOUS_FIRST_NAME, 'last_name' => '', 'neighbourhood_name' => null, 'address_line1' => self::MASK, 'address_line2' => null,
                'postal_code' => null, 'directions' => null, 'phone' => null, 'tax_office' => null, 'national_id' => null, 'anonymized_at' => $now,
            ]);
            DB::table('order_delivery_address_revisions')->whereIn('order_id', $ids)->update([
                'first_name' => self::ANONYMOUS_FIRST_NAME, 'last_name' => '', 'company_name' => null, 'neighbourhood_name' => null, 'address_line1' => self::MASK, 'address_line2' => null,
                'postal_code' => null, 'directions' => null, 'phone' => null, 'reason' => self::MASK, 'anonymized_at' => $now,
            ]);
            // ck_order_addresses_corporate: both are masked, not removed.
            DB::table('order_addresses')->whereIn('order_id', $ids)->whereNotNull('company_name')->update(['company_name' => self::MASK]);
            DB::table('order_addresses')->whereIn('order_id', $ids)->whereNotNull('tax_number')->update(['tax_number' => self::MASK]);
            // The filled contract names the buyer: the copy goes, its hash stays as the proof of what was accepted (YSL-16).
            DB::table('order_legal_acceptances')->whereIn('order_id', $ids)->update(['rendered_html' => null, 'rendered_pdf_path' => null, 'rendered_pdf_hash' => null, 'accepted_ip_hash' => null, 'accepted_user_agent_hash' => null]);
            DB::table('orders')->whereIn('id', $ids)->update(['anonymized_at' => $now, 'customer_note' => null, 'updated_at' => $now]);
        });
        Storage::disk('local')->delete($copies);
    }
}
