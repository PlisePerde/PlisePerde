<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Marks a record whose translation rows carry the review state (`is_ready`, `description_draft`, `source_changed_at`):
 * each language is published on its own (DIL-08, CEV-14).
 */
interface ReviewableTranslations extends Translatable
{
    /**
     * The row of one language, or null while the record is not translated into it.
     */
    public function translation(string $locale): ?Model;

    public function isPublishedIn(string $locale): bool;
}
