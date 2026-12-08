<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Models\Contracts\ReviewableTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The review state of content translations: whether a language is published (CEV-14), approving a waiting AI draft
 * (CEV-22) and the "source changed" mark that sends the other languages back to review while they stay online (CEV-32).
 */
final readonly class TranslationReview
{
    public function __construct(private Locales $locales) {}

    /**
     * The review columns of one submitted language tab. The main language is always published (its record status decides);
     * an approved draft replaces the live description, otherwise the draft waits beside it.
     *
     * @param  array<string, mixed>  $row  the submitted tab
     * @param  array<string, mixed>  $attributes  the text columns about to be written
     * @return array<string, mixed> `$attributes` plus the review columns
     */
    public function apply(array $row, string $locale, ?Model $current, array $attributes): array
    {
        $attributes['is_ready'] = $locale === $this->locales->default()->code
            || (array_key_exists('is_ready', $row) ? (bool) $row['is_ready'] : (bool) ($current?->getAttribute('is_ready') ?? true));

        if (! array_key_exists('description_draft', $row)) {
            return $attributes;
        }

        $draft = trim((string) ($row['description_draft'] ?? ''));

        if ($this->approves($row)) {
            return [...$attributes, 'description' => $draft, 'description_draft' => null];
        }

        return [...$attributes, 'description_draft' => $draft === '' ? null : $draft];
    }

    /**
     * Whether the submitted tab publishes its waiting draft as the live description (CEV-22); the writer records who did it (MSF-30).
     *
     * @param  array<string, mixed>  $row  the submitted tab
     */
    public function approves(array $row): bool
    {
        return trim((string) ($row['description_draft'] ?? '')) !== '' && (bool) ($row['approve_draft'] ?? false);
    }

    /**
     * Whether any of the text columns differs from the stored row.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $fields
     */
    public function textChanged(Model $current, array $attributes, array $fields): bool
    {
        return array_any($fields, fn (string $field): bool => array_key_exists($field, $attributes) && (string) $current->getAttribute($field) !== (string) $attributes[$field]);
    }

    /**
     * The main-language text changed: every other language of the record waits for a new look. Nothing is unpublished.
     */
    public function markSourceChanged(string $table, string $foreignKey, int $recordId): void
    {
        DB::table($table)->where($foreignKey, $recordId)->where('locale', '<>', $this->locales->default()->code)->update(['source_changed_at' => now()]);
    }

    /**
     * The text of this language was written again, so it has seen the current source.
     */
    public function clearSourceChanged(string $table, string $foreignKey, int $recordId, string $locale): void
    {
        DB::table($table)->where($foreignKey, $recordId)->where('locale', $locale)->update(['source_changed_at' => null]);
    }

    /**
     * One language of a page or post was written again with a different text.
     */
    public function track(string $table, string $foreignKey, int $recordId, string $locale): void
    {
        $locale === $this->locales->default()->code
            ? $this->markSourceChanged($table, $foreignKey, $recordId)
            : $this->clearSourceChanged($table, $foreignKey, $recordId, $locale);
    }

    /**
     * @return list<string> the review columns a language tab reads back
     */
    public function formFields(?object $record): array
    {
        return $record instanceof ReviewableTranslations ? ['is_ready', 'description_draft', 'source_changed_at'] : [];
    }
}
