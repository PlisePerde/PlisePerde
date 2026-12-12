<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Schemas;

use App\Models\Review;

/**
 * Addresses of a review's photos from the `photo_files` column the review table query selects.
 */
final class ReviewPhotoUrls
{
    /**
     * @return list<string>
     */
    public static function of(Review $record): array
    {
        $ids = array_filter(explode(',', (string) $record->getAttribute('photo_files')));

        return array_values(array_map(static fn (string $name): string => route('review.photo', ['fileName' => $name]), $ids));
    }
}
