<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

/**
 * The price slider of a listing (LST-17): the band it draws, in minor units on whole currency units, and the `min`/`max`
 * URL values (whole units, LST-10) a chosen pair of ends stands for. An end resting on the edge of the products is no limit.
 */
final readonly class ListingPriceBand
{
    /**
     * @param  array{min: int|null, max: int|null}  $bounds  lowest and highest price of the listing without the price filter
     * @return array{min: int, max: int, low: int, high: int, step: int}|null null while there is neither a price nor a chosen limit
     */
    public function for(array $bounds, ListingState $state): ?array
    {
        $unit = $this->unit();
        // A limit from the address may lie outside the products; the slider still has to show it.
        $values = array_values(array_filter([$this->floor($bounds['min']), $this->ceil($bounds['max']), $state->minMinor, $state->maxMinor], is_int(...)));

        if ($values === []) {
            return null;
        }

        $min = min($values);
        $max = max(max($values), $min + $unit);

        return ['min' => $min, 'max' => $max, 'low' => $state->minMinor ?? $min, 'high' => $state->maxMinor ?? $max, 'step' => $unit];
    }

    /**
     * Whether the slider can change the list (LST-22, spec 096): a limit is set, or the listed prices span more than one whole unit.
     * When every product costs the same, the band above would be one unit wide and both ends would sit on the same price.
     *
     * @param  array{min: int|null, max: int|null}  $bounds
     */
    public function narrows(array $bounds, ListingState $state): bool
    {
        if ($state->minMinor !== null || $state->maxMinor !== null) {
            return true;
        }

        $floor = $this->floor($bounds['min']);
        $ceil = $this->ceil($bounds['max']);

        return $floor !== null && $ceil !== null && $bounds['min'] !== $bounds['max'] && $ceil > $floor;
    }

    /**
     * @param  array{min: int|null, max: int|null}  $bounds
     * @return array{min: string, max: string} empty for "no limit"
     */
    public function limits(array $bounds, int $lowMinor, int $highMinor): array
    {
        $unit = $this->unit();
        $floor = $this->floor($bounds['min']);
        $ceil = $this->ceil($bounds['max']);
        $low = max(0, min($lowMinor, $highMinor));
        $high = max(0, $lowMinor, $highMinor);

        return [
            'min' => $floor !== null && $low <= $floor ? '' : (string) intdiv($low, $unit),
            'max' => $ceil !== null && $high >= $ceil ? '' : (string) intdiv((int) $this->ceil($high), $unit),
        ];
    }

    private function floor(?int $minor): ?int
    {
        return $minor === null ? null : intdiv($minor, $this->unit()) * $this->unit();
    }

    private function ceil(?int $minor): ?int
    {
        return $minor === null ? null : intdiv($minor + $this->unit() - 1, $this->unit()) * $this->unit();
    }

    private function unit(): int
    {
        return config()->integer('pricing.minor_per_unit');
    }
}
