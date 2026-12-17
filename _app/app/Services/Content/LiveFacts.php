<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Province;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ScaledDecimal;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\BillableSizeResolver;
use App\Settings\ProductionSettings;
use App\Settings\ServiceSettings;
use App\ValueObjects\Dimensions;

/**
 * The live numbers of an editor-written text (spec 087 design.md, "Teknik Föy"): a token in the text stands for a value the shop
 * really uses, read when the page is built, so an article cannot drift from the price rule, the production day or the service area.
 *
 * Plain tokens: `{size_step}` (10 cm), `{flat_area}` (1 m²), `{order_cutoff}` (14:00), `{service_provinces}`
 * (the provinces with a fitting team, joined) and `{service_province_count}`. Sized tokens take a width and a height in centimetres:
 * `{rounded:87x143}` (the priced size), `{area:87x143}` (the priced area) and `{rule:87x143}` (flat price or area price).
 */
final class LiveFacts
{
    public const array TOKENS = ['{size_step}', '{flat_area}', '{order_cutoff}', '{service_provinces}', '{service_province_count}', '{rounded:WxH}', '{area:WxH}', '{rule:WxH}'];

    private const string SIZED = '/\{(rounded|area|rule):(\d{1,4})x(\d{1,4})\}/';

    private const int MM_PER_CM = 10;

    private const int AREA_SCALE = 2;

    /** @var list<string>|null */
    private ?array $provinces = null;

    public function __construct(
        private readonly BillableSizeResolver $billable,
        private readonly ProductionSettings $production,
        private readonly ServiceSettings $services,
        private readonly SizeFormatter $sizes,
        private readonly MoneyFormatter $numbers,
    ) {}

    /**
     * Every text of a block list (headings, paragraphs, list items, table cells) with its tokens filled.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return array<int|string, mixed>
     */
    public function fillAll(array $blocks, string $locale): array
    {
        return array_map(fn (mixed $value): mixed => is_array($value) ? $this->fillAll($value, $locale) : (is_string($value) ? $this->fill($value, $locale) : $value), $blocks);
    }

    public function fill(string $text, string $locale): string
    {
        if (! str_contains($text, '{')) {
            return $text;
        }

        $text = (string) preg_replace_callback(self::SIZED, fn (array $match): string => $this->sized($match[1], (int) $match[2] * self::MM_PER_CM, (int) $match[3] * self::MM_PER_CM, $locale), $text);

        return strtr($text, [
            '{size_step}' => $this->sizes->centimetres($this->billable->roundUp(1), $locale),
            '{flat_area}' => $this->squareMetres($this->billable->flatArea(), $locale),
            '{order_cutoff}' => (string) $this->production->daily_cutoff_time,
            '{service_provinces}' => $this->joined($this->provinceNames(), $locale),
            '{service_province_count}' => (string) count($this->provinceNames()),
        ]);
    }

    private function sized(string $kind, int $widthMm, int $heightMm, string $locale): string
    {
        $width = $this->billable->roundUp($widthMm);
        $height = $this->billable->roundUp($heightMm);
        $area = $width * $height;

        return match ($kind) {
            'rounded' => $this->sizes->centimetreSize($width, $height, $locale),
            'area' => $this->squareMetres($area, $locale, keepZeros: true),
            default => (string) __($area <= $this->billable->flatArea() ? 'live_facts.flat_price' : 'live_facts.area_price', [], $locale),
        };
    }

    /**
     * An area in square metres; a table column keeps both decimals so its figures line up ("1,10 m²"), a sentence drops them ("1 m²").
     */
    private function squareMetres(int $areaMm2, string $locale, bool $keepZeros = false): string
    {
        $value = ScaledDecimal::format(ScaledDecimal::ratio($areaMm2, Dimensions::MM2_PER_M2, self::AREA_SCALE), self::AREA_SCALE, $this->numbers->decimalSeparator($locale), $keepZeros);

        return (string) __('live_facts.square_metres', ['value' => $value], $locale);
    }

    /**
     * @param  list<string>  $names
     */
    private function joined(array $names, string $locale): string
    {
        $last = array_pop($names);

        return $names === [] ? (string) $last : implode(', ', $names).__('live_facts.last_joiner', [], $locale).$last;
    }

    /**
     * @return list<string>
     */
    private function provinceNames(): array
    {
        return $this->provinces ??= array_values(array_map(strval(...), Province::query()
            ->whereIn('official_code', Province::officialCodes($this->services->service_provinces))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name')
            ->all()));
    }
}
