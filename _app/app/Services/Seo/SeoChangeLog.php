<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\SeoMetadata;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Facades\Auth;

/**
 * Who changed which search fields of which page and language, with the old and the new value (BO-03).
 */
final readonly class SeoChangeLog
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(SeoTarget $target, string $locale, array $before, array $after, ?SeoMetadata $row): void
    {
        $actor = Auth::user();
        $changed = array_keys(array_filter($after, static fn (mixed $value, string $field): bool => ($before[$field] ?? null) !== $value, ARRAY_FILTER_USE_BOTH));

        if (! $actor instanceof User || $changed === []) {
            return;
        }

        $fields = array_flip($changed);

        $this->audit->record('content', 'seo_changed', 'Search fields changed', ['target' => $target->key(), 'locale' => $locale, 'old' => array_intersect_key($before, $fields), 'new' => array_intersect_key($after, $fields)], $row, $actor);
    }
}
