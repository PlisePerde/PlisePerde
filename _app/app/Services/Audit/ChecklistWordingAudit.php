<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\InstallationChecklistItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The wording of a checklist line lives in translation rows, which the model's own audit does not see: old and new text per
 * language are written here.
 */
final readonly class ChecklistWordingAudit
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<array-key, mixed>  $before  language => wording before the save
     */
    public function record(InstallationChecklistItem $item, array $before): void
    {
        $actor = Auth::user();
        $after = $item->translations()->pluck('label', 'locale')->all();
        $locales = array_filter(array_keys($before + $after), static fn (int|string $locale): bool => ($before[$locale] ?? null) !== ($after[$locale] ?? null));

        if (! $actor instanceof User || $locales === []) {
            return;
        }

        $changed = array_flip($locales);

        $this->audit->record(InstallationChecklistItem::AUDIT_LOG, 'checklist_wording_changed', 'Checklist wording changed', ['old' => array_intersect_key($before, $changed), 'new' => array_intersect_key($after, $changed)], $item, $actor);
    }
}
