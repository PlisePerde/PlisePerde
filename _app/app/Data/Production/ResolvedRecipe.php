<?php

declare(strict_types=1);

namespace App\Data\Production;

/**
 * Result of applying a recipe to one configuration: material needs for stock and cut sizes for the workshop.
 * It is stored as the order line's production snapshot, so a later recipe change never alters it (URT-05, URT-07).
 */
final readonly class ResolvedRecipe
{
    /**
     * @param  int|null  $billOfMaterialsId  null for a stocked item (standard, fabric sample) that needs no recipe sheet: its variant's material (STK-02)
     * @param  array<int, int>  $materials  material_id => quantity in the material's unit, for the whole line
     * @param  list<array{key: string, label: string|null, value: int}>  $outputs
     */
    public function __construct(public ?int $billOfMaterialsId, public int $version, public array $materials, public array $outputs) {}

    /**
     * @return array<string, mixed>
     */
    public function toSnapshot(): array
    {
        return ['v' => 1, 'bom_id' => $this->billOfMaterialsId, 'bom_version' => $this->version, 'materials' => $this->materials, 'outputs' => $this->outputs];
    }
}
