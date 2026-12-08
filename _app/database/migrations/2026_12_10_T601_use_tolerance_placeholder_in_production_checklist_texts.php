<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A hand-written "±1 mm" in a quality checklist text contradicted the tolerance the system enforces (T5-v2-001). The figure becomes the
 * `:tolerance` placeholder, which the quality screens fill with the order line's real tolerance. Rows are only rewritten, never removed.
 */
return new class extends Migration
{
    private const string WRITTEN_TOLERANCE = '/±\s*\d+(?:[.,]\d+)?\s*mm/u';

    public function up(): void
    {
        DB::table('quality_checklist_items')->orderBy('id')->each(function (object $item): void {
            $replacement = '±:tolerance mm';
            $label = (string) preg_replace(self::WRITTEN_TOLERANCE, $replacement, (string) $item->label);
            $description = $item->description === null ? null : (string) preg_replace(self::WRITTEN_TOLERANCE, $replacement, (string) $item->description);

            if ($label !== $item->label || $description !== $item->description) {
                DB::table('quality_checklist_items')->where('id', $item->id)->update(['label' => $label, 'description' => $description]);
            }
        });
    }

    public function down(): void
    {
        // The written figure is not recoverable and the placeholder reads correctly on its own.
    }
};
