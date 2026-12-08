<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use App\Models\SeoMetadata;
use App\Services\Seo\SeoMetadataStore;

/**
 * The stored SEO fields of one record, per language: the store writes every language at once, so a change of one language
 * starts from all of them.
 */
final class SeoRows
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function of(string $column, int $id): array
    {
        $rows = [];

        foreach (SeoMetadata::query()->where($column, $id)->get() as $row) {
            $rows[(string) $row->locale] = array_intersect_key($row->attributesToArray(), SeoMetadataStore::DEFAULTS);
        }

        return $rows;
    }
}
