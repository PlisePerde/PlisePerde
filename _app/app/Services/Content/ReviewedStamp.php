<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The "Reviewed" date of one language of a page or post (translation.md 10.1, step 3). Ticking the box stamps the moment; a box that
 * stays ticked keeps its date, unless the text changed meanwhile: a changed text falls back to review (CEV-32), and the reviewer
 * ticks the box anew to stamp it again.
 */
final class ReviewedStamp
{
    /**
     * @param  string|null  $previous  the stored `reviewed_at`, null when the language was not reviewed
     * @return string|null the value to store
     */
    public function next(?string $previous, bool $reviewed, bool $textChanged): ?string
    {
        if (! $reviewed) {
            return null;
        }

        if ($previous === null) {
            return now()->toDateTimeString();
        }

        return $textChanged ? null : $previous;
    }
}
