<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Enums\InfoPageKey;
use App\Services\Content\InfoPages;
use App\Services\Content\LiveFacts;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\PriceAtlas;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\PriceMapDrawing;
use App\Services\Pricing\WizardPriceLimiter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The price map of the prices page (spec 087, ADR-0826): the visitor gives one size and reads every line of the range priced at it,
 * cheapest first, beside a drawing of the size against the flat price area. It opens at the first ready-made size, or at the size the
 * address names (the form works without a script as a plain GET). Nothing is added to a cart; the next step is the calculator page, reached by its clean address (ADR-0836).
 */
final class PriceMap extends Component
{
    public string $widthCm = '';

    public string $heightCm = '';

    /** The size the ladder shows: the last one that was valid. */
    #[Locked]
    public int $shownWidth = 0;

    #[Locked]
    public int $shownHeight = 0;

    #[Locked]
    public bool $limited = false;

    /** The page the map stands on: the form posts back to it as a plain GET when no script runs. */
    #[Locked]
    public string $pagePath = '';

    public function mount(PriceAtlas $atlas): void
    {
        $limits = $atlas->limits(app()->getLocale());
        $asked = [filter_var(request()->query('en'), FILTER_VALIDATE_INT), filter_var(request()->query('boy'), FILTER_VALIDATE_INT)];
        $preset = $atlas->presets()[0] ?? ['width' => 100, 'height' => 100];
        $fits = is_int($asked[0]) && is_int($asked[1]) && $this->fits($asked[0], $asked[1], $limits);
        [$width, $height] = $fits ? $asked : [$preset['width'], $preset['height']];

        $this->pagePath = request()->getPathInfo();
        $this->show((int) $width, (int) $height);
    }

    public function preset(int $index, PriceAtlas $atlas, WizardPriceLimiter $limiter): void
    {
        $size = $atlas->presets()[$index] ?? null;

        if ($size !== null && $this->allowed($limiter)) {
            $this->resetValidation();
            $this->show($size['width'], $size['height']);
        }
    }

    public function measure(PriceAtlas $atlas, WizardPriceLimiter $limiter): void
    {
        $limits = $atlas->limits(app()->getLocale());
        $this->validate([
            'widthCm' => ['required', 'integer', 'min:'.$limits['minWidth'], 'max:'.$limits['maxWidth']],
            'heightCm' => ['required', 'integer', 'min:'.$limits['minHeight'], 'max:'.$limits['maxHeight']],
        ], [
            'widthCm.*' => __('store.price_map.size_invalid', ['min' => $limits['minWidth'], 'max' => $limits['maxWidth']]),
            'heightCm.*' => __('store.price_map.size_invalid', ['min' => $limits['minHeight'], 'max' => $limits['maxHeight']]),
        ]);

        if ($this->allowed($limiter)) {
            $this->show((int) $this->widthCm, (int) $this->heightCm);
        }
    }

    /**
     * A size field left after a change prices the new size when both fields hold a valid one (DS-40: checked on leaving the field).
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['widthCm', 'heightCm'], true)) {
            $this->measure(app(PriceAtlas::class), app(WizardPriceLimiter::class));
        }
    }

    public function render(PriceAtlas $atlas, PriceDisplay $display, MoneyFormatter $formatter, InfoPages $pages, LiveFacts $facts, SizeFormatter $sizes): View
    {
        $locale = app()->getLocale();
        $limits = $atlas->limits($locale);
        $sized = fn (string $kind): string => $facts->fill('{'.$kind.':'.$this->shownWidth.'x'.$this->shownHeight.'}', $locale);
        $zone = $display->zone();
        $money = static fn (?int $minor): ?string => $minor === null ? null : $formatter->format($display->money($minor, $zone), $locale);
        $rungs = array_map(static fn (array $rung): array => [...$rung, 'price' => $money($rung['minor']), 'squareMetre' => $money($rung['squareMetreMinor']), 'above' => $money($rung['aboveMinor'])], $atlas->ladder($this->shownWidth, $this->shownHeight, $locale));
        $billedWidth = $atlas->billed($this->shownWidth);
        $billedHeight = $atlas->billed($this->shownHeight);

        return view('livewire.store.price-map', [
            'rungs' => $rungs,
            'presets' => $atlas->presets(),
            'limits' => $limits,
            'size' => $sizes->centimetreSize($this->shownWidth * 10, $this->shownHeight * 10, $locale),
            'billedSize' => $sized('rounded'),
            'billedArea' => $sized('area'),
            'rule' => $sized('rule'),
            'drawing' => PriceMapDrawing::for($limits['maxWidth'], $limits['maxHeight'], $atlas->flatAreaCm2(), $this->shownWidth, $this->shownHeight, $billedWidth, $billedHeight),
            'flatArea' => $facts->fill('{flat_area}', $locale),
            'taxLabel' => $display->cardLabel(),
            'calculatorUrl' => $this->calculatorUrl($pages),
        ]);
    }

    private function show(int $width, int $height): void
    {
        $this->shownWidth = $width;
        $this->shownHeight = $height;
        $this->widthCm = (string) $width;
        $this->heightCm = (string) $height;
    }

    private function allowed(WizardPriceLimiter $limiter): bool
    {
        $this->limited = ! $limiter->attempt((string) request()->ip(), session()->getId());

        return ! $this->limited;
    }

    /**
     * @param  array{minWidth: int, maxWidth: int, minHeight: int, maxHeight: int}  $limits
     */
    private function fits(int $width, int $height, array $limits): bool
    {
        return $width >= $limits['minWidth'] && $width <= $limits['maxWidth'] && $height >= $limits['minHeight'] && $height <= $limits['maxHeight'];
    }

    /**
     * The calculator page's own clean address, or null while that page is not published in the language shown. No size rides in the
     * address: a parameterised copy of the page would be a crawlable duplicate whose canonical and hreflang disagree (ADR-0836).
     */
    private function calculatorUrl(InfoPages $pages): ?string
    {
        return $pages->path(InfoPageKey::PriceCalculator, app()->getLocale());
    }
}
