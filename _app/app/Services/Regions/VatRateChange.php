<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Exceptions\Regions\TaxRuleException;
use App\Models\ZoneTaxRule;
use Illuminate\Support\Facades\DB;

/**
 * A new VAT rate of one zone and tax class from a day on (BLG-21): the rate that is open then ends on that day and the new one
 * is a row of its own. No stored rate is rewritten, so orders and quotes keep the figures they were priced with. A start in the
 * past is refused, and so is one that does not come after the open rate's own start; then nothing is written.
 */
final readonly class VatRateChange
{
    private const string TAX_CODE = 'vat';

    public function __construct(private TaxRuleGuard $guard) {}

    /**
     * @param  array{numerator: int, denominator: int}  $rate
     *
     * @throws TaxRuleException
     */
    public function from(int $zoneId, int $taxClassId, array $rate, string $validFrom, ?int $userId): ZoneTaxRule
    {
        if ($validFrom < now()->toDateString()) {
            throw TaxRuleException::pastStart();
        }

        return DB::transaction(function () use ($zoneId, $taxClassId, $rate, $validFrom, $userId): ZoneTaxRule {
            $open = ZoneTaxRule::query()->where(['zone_id' => $zoneId, 'tax_class_id' => $taxClassId, 'tax_code' => self::TAX_CODE])
                ->whereNull('valid_until')->lockForUpdate()->orderByDesc('valid_from')->first();

            if ($open instanceof ZoneTaxRule && $open->valid_from->toDateString() < $validFrom) {
                $open->update(['valid_until' => $validFrom]);
            }

            // A rate that starts on or after the new one is still open here, so the overlap check refuses the whole change.
            $this->guard->assertNoOverlap($zoneId, $taxClassId, self::TAX_CODE, $validFrom, null);

            return ZoneTaxRule::query()->create([
                'zone_id' => $zoneId, 'tax_class_id' => $taxClassId, 'tax_code' => self::TAX_CODE, 'valid_from' => $validFrom,
                'rate_numerator' => $rate['numerator'], 'rate_denominator' => $rate['denominator'], 'created_by_user_id' => $userId,
            ]);
        });
    }
}
