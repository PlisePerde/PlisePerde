<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Zone;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;

/**
 * The VAT rates valid today in the shop's home zone, per tax class, read once per request.
 */
#[Scoped]
final class HomeTaxRate
{
    /** @var array<int, string>|null */
    private ?array $rates = null;

    public function __construct(private readonly CountryZones $zones) {}

    /**
     * @return string|null "%20", or null when the class has no rate valid today
     */
    public function of(int $taxClassId): ?string
    {
        return ($this->rates ??= $this->read())[$taxClassId] ?? null;
    }

    /**
     * @return array<int, string>
     */
    private function read(): array
    {
        $home = $this->zones->home();

        if (! $home instanceof Zone) {
            return [];
        }

        $today = now()->toDateString();
        $rates = [];

        foreach (DB::table('zone_tax_rules')->where('zone_id', $home->id)->where('valid_from', '<=', $today)->where(static function ($query) use ($today): void {
            $query->whereNull('valid_until')->orWhere('valid_until', '>', $today);
        })->orderBy('id')->get(['tax_class_id', 'rate_numerator', 'rate_denominator']) as $rule) {
            $rates[(int) $rule->tax_class_id] = '%'.TaxRateForm::toPercent((int) $rule->rate_numerator, (int) $rule->rate_denominator);
        }

        return $rates;
    }
}
