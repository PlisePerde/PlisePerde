<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Filament\Schemas\RelatedLinksSection;
use App\Models\User;
use App\Services\Content\RelatedLinks\RelatedLinkSets;
use App\Services\Localization\Locales;

/**
 * Edit page behaviour for hosts that embed `RelatedLinksSection`: after the record is saved, the mode and the manual targets of
 * every language tab are written through `RelatedLinkSets` (ADR-0789). Nothing is written while nothing changed, so an unrelated
 * edit never empties the page cache. The source is the edited record; a target the pool does not offer is dropped by the service.
 */
trait SavesRelatedLinks
{
    /**
     * @param  array<string, mixed>  $state  the raw form state
     */
    protected function persistRelatedLinks(array $state): void
    {
        $record = $this->getRecord();
        $type = RelatedLinksSection::sourceType($record);
        $rows = $state['related_links'] ?? null;

        if ($type === null || ! is_array($rows) || ! auth()->user() instanceof User) {
            return;
        }

        $sets = app(RelatedLinkSets::class);

        if (! $sets->available()) {
            return;
        }

        $id = (int) $record->getKey();

        foreach (app(Locales::class)->active() as $locale) {
            $row = $rows[$locale->code] ?? null;

            if (! is_array($row)) {
                continue;
            }

            $mode = in_array($row['mode'] ?? null, ['auto', 'manual', 'off'], true) ? (string) $row['mode'] : 'auto';
            $targets = [];

            for ($slot = 1; $slot <= RelatedLinksSection::SLOTS; $slot++) {
                $parsed = RelatedLinksSection::parse((string) ($row['slot_'.$slot] ?? ''));

                if ($parsed !== null && ! in_array(['type' => $parsed[0], 'id' => $parsed[1]], $targets, true)) {
                    $targets[] = ['type' => $parsed[0], 'id' => $parsed[1]];
                }
            }

            $current = $sets->mode($type, $id, $locale->code);
            $shown = array_map(static fn ($link): array => ['type' => $link->type, 'id' => $link->id], $sets->for($type, $id, $locale->code));

            if ($mode === $current && ($mode !== 'manual' || $shown === $targets)) {
                // An automatic page is re-read after every save: its text may have changed (a changed list moves the cache versions).
                if ($mode === 'auto') {
                    $sets->refresh($type, $id, $locale->code);
                }

                continue;
            }

            $sets->saveManual($type, $id, $locale->code, $mode, $targets);
        }
    }
}
