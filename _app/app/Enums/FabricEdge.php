<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The cross-section of a fabric series (spec 112): a catalogue leaf is cut to it, a zigzag for a folded cloth and a row of cells for a
 * honeycomb one.
 */
enum FabricEdge: string implements HasLabel
{
    case Pleat = 'pleat';
    case Cell = 'cell';

    public function getLabel(): string
    {
        return (string) __('admin.catalogs.edges.'.$this->value);
    }
}
