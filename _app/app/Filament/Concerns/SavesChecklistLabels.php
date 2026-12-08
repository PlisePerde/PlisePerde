<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\InstallationChecklistItem;
use App\Services\Audit\ChecklistWordingAudit;

/**
 * Create and edit pages of a checklist item: the per-language wording is typed as form fields `labels.{locale}` and written to the
 * translation rows after the item is saved; on edit the fields are filled from those rows.
 */
trait SavesChecklistLabels
{
    /**
     * @var array<string, string>
     */
    private array $typedLabels = [];

    /**
     * @var array<string, string|null>
     */
    private array $typedHelpTexts = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function stripLabels(array $data): array
    {
        /** @var array<string, string> $labels */
        $labels = $data['labels'] ?? [];
        $this->typedLabels = $labels;
        /** @var array<string, string|null> $helpTexts */
        $helpTexts = $data['help_texts'] ?? [];
        $this->typedHelpTexts = $helpTexts;
        unset($data['labels'], $data['help_texts']);

        return $data;
    }

    protected function writeLabels(InstallationChecklistItem $item): void
    {
        $before = $item->translations()->pluck('label', 'locale')->all();

        foreach ($this->typedLabels as $locale => $label) {
            $text = trim((string) $label);

            // A language left empty has no translation: an old one is removed, no empty row is written (the page falls back to the default language).
            if ($text === '') {
                $item->translations()->where('locale', $locale)->delete();

                continue;
            }

            $help = trim((string) ($this->typedHelpTexts[$locale] ?? ''));
            $item->translations()->updateOrCreate(['locale' => $locale], ['label' => $text, 'help_text' => $help === '' ? null : $help]);
        }

        app(ChecklistWordingAudit::class)->record($item, $before);
    }
}
