<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Page;
use App\Models\Post;
use App\Services\Routing\SlugRegistry;

/**
 * A fingerprint of what the editor of a page or post sees, to tell whether somebody else saved since (BU-04).
 */
final readonly class ContentStamp
{
    public function __construct(private SlugRegistry $slugs) {}

    public function of(Page|Post $record): string
    {
        // Read again, so what is compared is what the database holds now.
        $record = $record->fresh(['translations']) ?? $record;
        $seen = [(string) $record->getRawOriginal('status'), (string) $record->getRawOriginal('publish_at'), (string) $record->getRawOriginal('published_at')];

        foreach ($record->translations->sortBy('locale') as $translation) {
            $blocks = $this->sorted($translation->content_blocks);
            $seen[] = [$translation->locale, (string) $translation->title, (string) ($translation->getAttribute('summary') ?? $translation->getAttribute('excerpt')), (bool) $translation->is_ready, $this->slugs->slugOf($record, $translation->locale), $blocks];
        }

        // Taken from one canonical form: the database may reorder the keys of stored JSON (DBC-44).
        return hash('sha256', (string) json_encode($seen));
    }

    private function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        ksort($value);

        return array_map($this->sorted(...), $value);
    }
}
