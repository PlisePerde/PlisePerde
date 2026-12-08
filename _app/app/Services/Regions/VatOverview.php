<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * The VAT rates in force and the way each active zone shows VAT, as lines for the tax settings page. Read only.
 */
final readonly class VatOverview
{
    private const string TAX_CODE = 'vat';

    public function __construct(private Locales $locales, private ShopClock $clock) {}

    /**
     * One line per active zone and active tax class: today's rate and the next one when it is already entered. A zone that is
     * exempt charges nothing and gets one line instead.
     *
     * @return list<string>
     */
    public function rateLines(): array
    {
        $classes = DB::table('tax_classes')->where('is_active', true)->orderBy('id')->pluck('name', 'id');
        $rules = DB::table('zone_tax_rules')->where('tax_code', self::TAX_CODE)->orderBy('valid_from')->get(['zone_id', 'tax_class_id', 'rate_numerator', 'rate_denominator', 'valid_from', 'valid_until']);
        $today = now()->toDateString();
        $lines = [];

        foreach ($this->zones() as $zone) {
            if ($zone['mode'] === 'exempt') {
                $lines[] = (string) __('order_ops.vat_rates.exempt_zone', ['zone' => $zone['name']]);

                continue;
            }

            foreach ($classes as $classId => $class) {
                $own = $rules->where('zone_id', $zone['id'])->where('tax_class_id', $classId);
                $current = $own->first(static fn (object $rule): bool => substr((string) $rule->valid_from, 0, 10) <= $today && ($rule->valid_until === null || substr((string) $rule->valid_until, 0, 10) > $today));
                $next = $own->first(static fn (object $rule): bool => substr((string) $rule->valid_from, 0, 10) > $today);
                $line = (string) __('order_ops.vat_rates.line', ['zone' => $zone['name'], 'class' => (string) $class, 'rate' => $current === null ? (string) __('order_ops.vat_rates.none') : '%'.TaxRateForm::toPercent((int) $current->rate_numerator, (int) $current->rate_denominator)]);

                if ($next !== null) {
                    $line .= ' '.__('order_ops.vat_rates.next', ['rate' => '%'.TaxRateForm::toPercent((int) $next->rate_numerator, (int) $next->rate_denominator), 'date' => $this->clock->displayDate((string) $next->valid_from)]);
                }

                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * How each active zone shows VAT.
     *
     * @return list<string>
     */
    public function displayLines(): array
    {
        return array_map(static fn (array $zone): string => (string) __('order_ops.vat_rates.display', [
            'zone' => $zone['name'],
            'mode' => $zone['mode'] === null ? (string) __('order_ops.vat_rates.none') : (string) __('admin.regions.tax_modes.'.$zone['mode']),
            'prices' => (string) __($zone['included'] && $zone['mode'] !== 'exempt' ? 'order_ops.vat_rates.included' : 'order_ops.vat_rates.excluded'),
        ]), $this->zones());
    }

    /**
     * @return array<int, string> id of an active zone => name
     */
    public function zoneChoices(): array
    {
        return array_column($this->zones(), 'name', 'id');
    }

    /**
     * @return array<int, string> id of an active tax class => name
     */
    public function classChoices(): array
    {
        return DB::table('tax_classes')->where('is_active', true)->orderBy('id')->pluck('name', 'id')->map(static fn (mixed $name): string => (string) $name)->all();
    }

    /**
     * @return list<array{id: int, name: string, mode: string|null, included: bool}>
     */
    private function zones(): array
    {
        $names = DB::table('zone_translations')->where('locale', $this->locales->default()->code)->pluck('name', 'zone_id');

        return array_values(DB::table('zones')->where('is_active', true)->orderBy('sort_order')->get(['id', 'code_key', 'tax_mode', 'prices_include_tax'])->map(static fn (object $zone): array => [
            'id' => (int) $zone->id, 'name' => (string) ($names[$zone->id] ?? $zone->code_key), 'mode' => $zone->tax_mode === null ? null : (string) $zone->tax_mode, 'included' => (bool) $zone->prices_include_tax,
        ])->all());
    }
}
