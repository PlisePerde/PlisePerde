<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Exceptions\Regions\ZoneException;
use App\Models\Zone;
use App\Models\ZoneTaxRule;
use App\Settings\RegionSettings;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a live zone sellable after the fact (BLG-03, BLG-21): activation is checked when the toggle flips, so removing the
 * last country or ending the only current rate of an active tax class later must be refused by the same rule.
 */
final readonly class LiveZoneGuard
{
    public function __construct(private CountryZones $zones, private ProtectedTaxClasses $protected, private BaseCurrency $baseCurrency) {}

    /**
     * Why a zone cannot go live yet (BLG-05, BLG-22, seeding.md step 5): no VAT mode, no country, a foreign currency without a chosen
     * exchange rate type (SED-08: it is never guessed), or (domestic / custom) no valid rate for an active tax class today. IBANs
     * and provider keys belong to the payment methods and the go-live checklist, not to the zone (ADR-0404).
     */
    public function activationBlocker(Zone $zone): ?string
    {
        if ($zone->tax_mode === null) {
            return 'tax_mode';
        }

        if (! DB::table('zone_countries')->where('zone_id', $zone->id)->exists()) {
            return 'country';
        }

        if ($zone->currency_code !== $this->baseCurrency->code() && blank(app(RegionSettings::class)->fx_rate_type)) {
            return 'fx_rate_type';
        }

        return $zone->tax_mode === 'exempt' || $this->classesWithoutRate($zone) === [] ? null : 'tax_rule';
    }

    /**
     * What the admin reads for an activation blocker; a missing VAT rate names the tax classes that have none.
     */
    public function blockerMessage(Zone $zone, string $reason): string
    {
        return (string) __('admin.regions.blockers.'.$reason, $reason === 'tax_rule' ? ['classes' => implode(', ', $this->classesWithoutRate($zone))] : []);
    }

    /**
     * Active or used tax classes without a rate valid today where the zone takes its VAT from: its own rules, or in the domestic mode the
     * home country's (BLG-24).
     *
     * @return list<string> names
     */
    private function classesWithoutRate(Zone $zone): array
    {
        $ruleZoneId = $zone->tax_mode === 'domestic' ? ($this->zones->home()->id ?? $zone->id) : $zone->id;
        $today = now()->toDateString();

        return array_values($this->protected->query()
            ->whereNotExists(static fn ($query) => $query->select(DB::raw('1'))->from('zone_tax_rules')->whereColumn('zone_tax_rules.tax_class_id', 'tax_classes.id')
                ->where('zone_id', $ruleZoneId)->where('valid_from', '<=', $today)
                ->where(static fn ($rule) => $rule->whereNull('valid_until')->orWhere('valid_until', '>', $today)))
            ->orderBy('name')->pluck('name')->map(static fn (mixed $name): string => (string) $name)->all());
    }

    /**
     * Why a live zone must stay on. Orders keep their own copy of zone, currency and tax figures, so open orders do not need the
     * switch; what would break is the shop itself: without the zone of its home country no price can be shown.
     */
    public function zoneDeactivationBlocker(Zone $zone): ?string
    {
        $home = app(RegionSettings::class)->default_country;

        return DB::table('zone_countries')->where('zone_id', $zone->id)->where('country_code', $home)->exists() ? 'home_zone' : null;
    }

    public function assertCountryMayLeave(Zone $zone): void
    {
        if ($zone->is_active && DB::table('zone_countries')->where('zone_id', $zone->id)->count() <= 1) {
            throw ZoneException::lastCountry();
        }
    }

    public function assertRateMayEnd(Zone $zone, ZoneTaxRule $rule, ?string $newValidUntil): void
    {
        if (! $zone->is_active || $zone->tax_mode === 'exempt') {
            return;
        }

        $today = now()->toDateString();

        if ($newValidUntil === null || $newValidUntil > $today) {
            return;
        }

        $otherCovers = DB::table('zone_tax_rules')->where('zone_id', $zone->id)->where('tax_class_id', $rule->tax_class_id)->where('id', '!=', $rule->id)
            ->where('valid_from', '<=', $today)
            ->where(static function ($query) use ($today): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>', $today);
            })->exists();

        if ($this->protected->includes($rule->tax_class_id) && ! $otherCovers) {
            throw ZoneException::rateGap();
        }
    }
}
