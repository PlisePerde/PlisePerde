<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * Language-specific images (ICR-51): a page shows the image made for its language, otherwise the common one (no language set).
 * Files in the bin are never shown.
 */
final class MediaForLocale
{
    /**
     * @param  iterable<BaseMedia>  $candidates  files competing for the same place
     */
    public function pick(iterable $candidates, string $locale): ?BaseMedia
    {
        return $this->ordered($candidates, $locale)->first();
    }

    /**
     * The files a page in this language may show: its own first, then the common ones, each group in the given order; files made
     * for another language or lying in the bin are left out.
     *
     * @param  iterable<BaseMedia>  $candidates
     * @return Collection<int, BaseMedia>
     */
    public function ordered(iterable $candidates, string $locale): Collection
    {
        /** @var Collection<int, BaseMedia> $shown */
        $shown = Collection::make($candidates)->filter(static fn (BaseMedia $media): bool => $media->getAttribute('trashed_at') === null);

        return $shown->filter(static fn (BaseMedia $media): bool => $media->getAttribute('locale') === $locale)
            ->concat($shown->filter(static fn (BaseMedia $media): bool => $media->getAttribute('locale') === null))
            ->values();
    }
}
