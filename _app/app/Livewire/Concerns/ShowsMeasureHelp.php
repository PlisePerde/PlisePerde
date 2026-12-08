<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Media\ResponsiveImage;
use App\Models\Option;
use App\Services\Media\ResponsiveImages;
use App\Settings\CatalogSettings;

/**
 * Help at the size step (W-04, W-05, W-06): how to measure for the chosen values, their drawing, the clearance they need and
 * the three point measurement. The component declares `groups`, `choices`, `widthInput` and `heightInput`.
 */
trait ShowsMeasureHelp
{
    private const int MEASURE_POINTS = 3;

    /** @var array<int, string> option id => the clearance the visitor measured, in millimetres */
    public array $clearances = [];

    /** @var array<string, array<int, string>> axis => the lengths measured at three points */
    public array $sizePoints = ['width' => [], 'height' => []];

    /**
     * The chosen values that have something to say about measuring.
     *
     * @return list<array{id: int, name: string, text: string|null, drawing: ResponsiveImage|null, clearance: string|null, minimum: int|null, short: bool}>
     */
    public function measureHelp(): array
    {
        $locale = app()->getLocale();
        $help = [];

        foreach ($this->chosenValues() as $option) {
            $text = $option->translated('measuring_text', $locale);
            $drawing = app(ResponsiveImages::class)->for($option->getFirstMedia(Option::MEASURE_DRAWING_COLLECTION));
            $clearance = $option->min_clearance_mm === null ? null : $option->translated('clearance_label', $locale);

            if (blank($text) && $drawing === null && blank($clearance)) {
                continue;
            }

            $help[] = [
                'id' => $option->id,
                'name' => (string) ($option->translatedOrDefault('name', $locale) ?? $option->value_key),
                'text' => blank($text) ? null : (string) $text,
                'drawing' => $drawing,
                'clearance' => blank($clearance) ? null : (string) $clearance,
                'minimum' => $option->min_clearance_mm,
                'short' => $this->clearanceTooSmall($option),
            ];
        }

        return $help;
    }

    public function threePointsOffered(): bool
    {
        return app(CatalogSettings::class)->three_point_measurement_enabled;
    }

    /**
     * Takes the smallest of the lengths measured at three points as the size; a made-to-measure blind must fit the narrowest spot.
     */
    public function useSmallestLength(string $axis): void
    {
        if (! $this->threePointsOffered() || ! in_array($axis, ['width', 'height'], true)) {
            return;
        }

        $lengths = [];

        foreach (array_slice($this->sizePoints[$axis] ?? [], 0, self::MEASURE_POINTS, true) as $typed) {
            $millimetres = $this->parseLength($typed);

            if ($millimetres !== null && $millimetres > 0) {
                $lengths[$typed] = $millimetres;
            }
        }

        if ($lengths === []) {
            return;
        }

        asort($lengths);
        $smallest = (string) array_key_first($lengths);

        if ($axis === 'width') {
            $this->widthInput = $smallest;
            $this->updatedWidthInput($smallest);
        } else {
            $this->heightInput = $smallest;
            $this->updatedHeightInput($smallest);
        }
    }

    private function clearanceTooSmall(Option $option): bool
    {
        $measured = trim($this->clearances[$option->id] ?? '');

        return $option->min_clearance_mm !== null && ctype_digit($measured) && (int) $measured < $option->min_clearance_mm;
    }

    /**
     * @return list<Option>
     */
    private function chosenValues(): array
    {
        $chosen = [];

        foreach ($this->groups as $step) {
            foreach ($step['options'] as $option) {
                if (($this->choices[$step['group']->code_key] ?? null) === $option->value_key) {
                    $chosen[] = $option;
                }
            }
        }

        return $chosen;
    }
}
