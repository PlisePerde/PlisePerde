<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;

/**
 * Writes alt text and title for several files and languages at once (ICR-47). A language left empty is not touched, so a
 * bulk run never erases text a person wrote; the stored shape is `custom_properties.alt.{locale}` and `.title.{locale}`.
 */
final class BulkMediaText
{
    public const string SOURCE_MANUAL = 'manual';

    /**
     * @param  iterable<Media>  $files
     * @param  array<string, string|null>  $alt  locale => alt text
     * @param  array<string, string|null>  $title  locale => title
     */
    public function apply(iterable $files, array $alt, array $title): int
    {
        $count = 0;

        foreach ($files as $media) {
            $altChanged = $this->merge($media, 'alt', $alt);
            $titleChanged = $this->merge($media, 'title', $title);

            if ($altChanged || $titleChanged) {
                $media->forceFill(['alt_text_source' => self::SOURCE_MANUAL])->save();
                $count++;
            }
        }

        return $count;
    }

    /**
     * The texts of one file exactly as typed: a language left empty loses its text. The bulk run above never erases.
     *
     * @param  array<string, string|null>  $alt  locale => alt text
     * @param  array<string, string|null>  $title  locale => title
     */
    public function replace(Media $media, array $alt, array $title): void
    {
        foreach (['alt' => $alt, 'title' => $title] as $property => $texts) {
            $current = $media->getCustomProperty($property);
            $current = is_array($current) ? $current : [];

            foreach ($texts as $locale => $text) {
                $text = trim((string) $text);

                if ($text === '') {
                    unset($current[$locale]);
                } else {
                    $current[$locale] = $text;
                }
            }

            $media->setCustomProperty($property, $current);
        }

        $media->forceFill(['alt_text_source' => self::SOURCE_MANUAL])->save();
    }

    /**
     * @param  array<string, string|null>  $texts
     */
    private function merge(Media $media, string $property, array $texts): bool
    {
        $current = $media->getCustomProperty($property);
        $current = is_array($current) ? $current : [];
        $changed = false;

        foreach ($texts as $locale => $text) {
            $text = trim((string) $text);

            if ($text === '' || ($current[$locale] ?? null) === $text) {
                continue;
            }

            $current[$locale] = $text;
            $changed = true;
        }

        if ($changed) {
            $media->setCustomProperty($property, $current);
        }

        return $changed;
    }
}
