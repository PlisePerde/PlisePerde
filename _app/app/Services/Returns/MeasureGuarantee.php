<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Settings\ReturnSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The measure guarantee (G-01). It is offered only while the shop switched it on, set its period and wrote its conditions
 * in the visitor's language. It judges nothing by itself: staff see whether a wrong-size request is inside it and decide.
 */
final readonly class MeasureGuarantee
{
    public const string COVERED = 'covered';

    public const string EXPIRED = 'expired';

    public const string TOO_MANY = 'too_many';

    public const string USED = 'used';

    public const string NOT_DELIVERED = 'not_delivered';

    public function __construct(private ReturnSettings $settings) {}

    /**
     * What a product page may promise, or null while the guarantee is not offered in this language.
     *
     * @return array{days: int, maxUnits: int|null, terms: string}|null
     */
    public function offer(string $locale): ?array
    {
        $terms = trim((string) ($this->settings->measure_guarantee_terms[$locale] ?? ''));

        return $this->settings->measure_guarantee_enabled && $this->settings->measure_guarantee_days !== null && $terms !== ''
            ? ['days' => $this->settings->measure_guarantee_days, 'maxUnits' => $this->settings->measure_guarantee_max_units, 'terms' => $terms]
            : null;
    }

    /**
     * Where a wrong-size request stands, or null when the guarantee does not apply to it at all.
     */
    public function standing(int $returnId): ?string
    {
        $return = DB::table('returns')->where('id', $returnId)->first(['order_id', 'reason_code', 'requested_at']);

        if (! $this->settings->measure_guarantee_enabled || $this->settings->measure_guarantee_days === null || $return === null || $return->reason_code !== ReturnReason::WrongSize->value) {
            return null;
        }

        // Once per order: an earlier wrong-size request that was not turned down has used it.
        $used = DB::table('returns')->where('order_id', $return->order_id)->where('reason_code', ReturnReason::WrongSize->value)->where('id', '<', $returnId)
            ->whereNotIn('status', [ReturnStatus::Rejected->value, ReturnStatus::CancelledByCustomer->value])->exists();
        $delivered = DB::table('order_status_history')->where('order_id', $return->order_id)->where('to_status', 'delivered')->min('occurred_at');
        $maximum = $this->settings->measure_guarantee_max_units;

        return match (true) {
            $used => self::USED,
            $delivered === null => self::NOT_DELIVERED,
            CarbonImmutable::parse((string) $delivered, 'UTC')->addDays($this->settings->measure_guarantee_days)->lessThan(CarbonImmutable::parse((string) $return->requested_at, 'UTC')) => self::EXPIRED,
            $maximum !== null && (int) DB::table('return_items')->where('return_id', $returnId)->sum('quantity') > $maximum => self::TOO_MANY,
            default => self::COVERED,
        };
    }
}
