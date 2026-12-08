<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Routing\SlugRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Turns the translation rows of a block-based record into the per-language state of the edit form.
 */
final class ContentBlocksState
{
    /**
     * The per-language form state of a page or post: texts, ready flag, address and the blocks the Builder expects.
     *
     * @param  Collection<int, covariant Model>  $translations
     * @param  list<string>  $extra  further text columns of the record kind
     * @return array<string, array<string, mixed>>
     */
    public static function of(Model $record, Collection $translations, string $summaryField, array $extra = []): array
    {
        $slugs = app(SlugRegistry::class);
        $state = [];

        foreach ($translations as $translation) {
            $state[$translation->getAttribute('locale')] = [
                'title' => $translation->getAttribute('title'),
                $summaryField => $translation->getAttribute($summaryField),
                'is_ready' => $translation->getAttribute('is_ready'),
                'reviewed' => $translation->getAttribute('reviewed_at') !== null,
                'slug' => $slugs->slugOf($record, $translation->getAttribute('locale')),
                'blocks' => array_map(self::block(...), (array) ($translation->getAttribute('content_blocks')['blocks'] ?? [])),
            ];

            foreach ($extra as $column) {
                $state[$translation->getAttribute('locale')][$column] = $translation->getAttribute($column);
            }
        }

        return $state;
    }

    /**
     * One stored block as Builder state; the lists of a table become one line per cell.
     *
     * @param  array<string, mixed>  $block
     * @return array{type: string, data: array<string, mixed>}
     */
    public static function block(array $block): array
    {
        if ($block['type'] === 'table') {
            $block['columns'] = implode("\n", (array) $block['columns']);
            $block['rows'] = array_map(static fn (array $row): array => ['cells' => implode("\n", $row)], (array) $block['rows']);
        }

        return ['type' => (string) $block['type'], 'data' => $block];
    }
}
