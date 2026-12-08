<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\RecipeMaterialRole;
use App\Models\Option;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The one source from a choice to a material (URT-02, URT-03): at most one material per option and role. Orders already
 * placed keep the materials copied onto their lines.
 */
final readonly class OptionMaterialMappings
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return list<array{material_role: string, material_id: int}>
     */
    public function of(Option $option): array
    {
        return array_values(DB::table('option_material_mappings')->where('option_id', $option->id)->orderBy('material_role')->get(['material_role', 'material_id'])
            ->map(static fn (\stdClass $row): array => ['material_role' => (string) $row->material_role, 'material_id' => (int) $row->material_id])->all());
    }

    /**
     * Replaces the option's mappings with the given rows.
     *
     * @param  list<array{material_role: string, material_id: int}>  $rows
     */
    public function replace(Option $option, array $rows): void
    {
        $byRole = [];

        foreach ($rows as $row) {
            $role = RecipeMaterialRole::from($row['material_role'])->value;

            if (isset($byRole[$role]) || ! DB::table('materials')->where('id', $row['material_id'])->exists()) {
                throw new InvalidArgumentException('Each role is mapped once, to an existing material.');
            }

            $byRole[$role] = (int) $row['material_id'];
        }

        DB::transaction(function () use ($option, $byRole): void {
            $before = array_column($this->of($option), 'material_id', 'material_role');
            DB::table('option_material_mappings')->where('option_id', $option->id)->delete();

            foreach ($byRole as $role => $materialId) {
                DB::table('option_material_mappings')->insert(['option_id' => $option->id, 'material_role' => $role, 'material_id' => $materialId, 'created_at' => now(), 'updated_at' => now()]);
            }

            $this->audit->record('production', 'option_materials_changed', 'Option material mapping changed', ['option' => $option->value_key, 'before' => $before, 'after' => $byRole]);
        });
    }
}
