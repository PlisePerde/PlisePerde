<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

/**
 * Filament's `HasLabel` for an enum whose labels live in one language group: "{labelGroup}.{value}". Selects, filters and badges
 * then read the same label from the enum itself, so a screen never repeats the group name.
 */
trait HasTranslatedLabel
{
    abstract public static function labelGroup(): string;

    public function getLabel(): string
    {
        return (string) __(static::labelGroup().'.'.$this->value);
    }
}
