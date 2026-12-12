<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Media\ResponsiveImage;
use App\Models\Option;
use App\Services\Media\ResponsiveImages;

/**
 * Help at the size step (W-04, W-06): how to measure for the chosen values, their drawing, and the clearance they need. The component declares `groups`, `choices`, `widthInput` and `heightInput`.
 */
trait ShowsMeasureHelp
{
    /** @var array<int, string> option id => the clearance the visitor measured, in millimetres */
    public array $clearances = [];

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
