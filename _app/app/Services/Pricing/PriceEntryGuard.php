<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\Zone;
use App\Services\Regions\CountryZones;
use Illuminate\Support\Facades\DB;

/**
 * Whether prices may be read as VAT-included (spec 062, KK-06): splitting the typed amount needs a home rate for every tax class a
 * price can use, so the switch stays off while one is missing, and the missing classes are named.
 */
final readonly class PriceEntryGuard
{
    public function __construct(private CountryZones $zones) {}

    /**
     * Why "prices include VAT" cannot be switched on now; null when it can.
     */
    public function refusal(): ?string
    {
        $home = $this->zones->home();

        if (! $home instanceof Zone || $home->tax_mode === null) {
            return (string) __('price_entry.no_home_zone');
        }

        if ($home->tax_mode === 'exempt') {
            return null;
        }

        $missing = $this->classesWithoutRate($home->id);

        return $missing === [] ? null : (string) __('price_entry.missing_home_rates', ['classes' => implode(', ', $missing)]);
    }

    /**
     * Whether any catalogue amount is stored that a change of the setting would read differently.
     *
     * The variant price-exception table is left out on purpose (DBA-12, CY-03): in v1 no screen writes it and no price path reads it, so a row
     * there cannot change any shown price; it joins this list when the exception-price screen arrives.
     */
    public function hasStoredPrices(): bool
    {
        return DB::table('product_variants')->where('base_price_minor', '<>', 0)->exists()
            || DB::table('price_matrix_cells')->exists()
            || DB::table('options')->where('price_adjustment_minor', '<>', 0)->exists()
            // Every other amount the help text names: dealer price lists, option surcharges per product and fixed campaign amounts (CY-03).
            || DB::table('customer_group_prices')->where('price_minor', '<>', 0)->exists()
            || DB::table('product_options')->where('price_adjustment_override_minor', '<>', 0)->exists()
            || DB::table('promotions')->where('fixed_amount_minor', '<>', 0)->exists()
            || DB::table('promotion_amounts')->where('amount_minor', '<>', 0)->exists();
    }

    /**
     * Active classes, and classes a product still uses, that have no VAT rule valid at home today.
     *
     * @return list<string> their names
     */
    private function classesWithoutRate(int $homeZoneId): array
    {
        $today = now()->toDateString();

        return array_values(DB::table('tax_classes')
            ->where(static function ($query): void {
                $query->where('is_active', true)->orWhereIn('id', DB::table('products')->select('tax_class_id'));
            })
            ->whereNotExists(static function ($query) use ($homeZoneId, $today): void {
                $query->select(DB::raw('1'))->from('zone_tax_rules')->whereColumn('zone_tax_rules.tax_class_id', 'tax_classes.id')->where('zone_id', $homeZoneId)
                    ->where('valid_from', '<=', $today)
                    ->where(static function ($rule) use ($today): void {
                        $rule->whereNull('valid_until')->orWhere('valid_until', '>', $today);
                    });
            })
            ->orderBy('name')->pluck('name')->map(static fn (mixed $name): string => (string) $name)->all());
    }
}
