<?php

declare(strict_types=1);

namespace App\Services\Content\Revisions;

use App\Models\Page;
use App\Models\Post;
use App\Services\Database\JsonDocument;
use App\Services\Routing\SlugRegistry;

/**
 * Every language of a page, post or the home page as one document: the stored texts and blocks, read fresh from the database.
 * The document is in canonical form, so two snapshots of the same content are equal on both engines (DBC-44).
 */
final readonly class ContentSnapshot
{
    public const int VERSION = 1;

    public function __construct(private SlugRegistry $slugs) {}

    /**
     * @return array{v: int, translations: array<string, array<string, mixed>>}
     */
    public function of(Page|Post $record): array
    {
        $record = $record->fresh(['translations']) ?? $record;
        $home = $record instanceof Page && $record->kind === Page::KIND_HOME;
        $translations = [];

        foreach ($record->translations as $translation) {
            $row = ['is_ready' => (bool) $translation->is_ready, 'blocks' => (array) ($translation->content_blocks['blocks'] ?? [])];

            if (! $home) {
                $row += [
                    'title' => (string) $translation->title,
                    'summary' => $translation->getAttribute($record instanceof Post ? 'excerpt' : 'summary'),
                    'slug' => $this->slugs->slugOf($record, (string) $translation->locale),
                ];
            }

            $translations[(string) $translation->locale] = $row;
        }

        return self::canonical($translations);
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @return array{v: int, translations: array<string, array<string, mixed>>}
     */
    public static function canonical(array $translations): array
    {
        ksort($translations);

        /** @var array{v: int, translations: array<string, array<string, mixed>>} $document */
        $document = JsonDocument::canonical(['v' => self::VERSION, 'translations' => $translations]);

        return $document;
    }
}
