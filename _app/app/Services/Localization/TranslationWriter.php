<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Exceptions\Catalog\CatalogRuleException;
use App\Models\Contracts\ReviewableTranslations;
use App\Models\Contracts\Translatable;
use App\Services\Audit\AuditLogger;
use App\Services\Routing\SlugRegistry;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes the language tabs of an admin form to the translation tables (and slugs). A language with an empty
 * name gets no row, so content is never published in a language that was not written (PM-13). Clearing the name of a
 * language that had text removes that row and frees its slug (ADR-0120), so no old text stays published.
 */
final readonly class TranslationWriter
{
    public function __construct(private TurkishText $text, private SlugRegistry $slugs, private TranslationReview $review, private Locales $locales, private AuditLogger $audit) {}

    /**
     * @param  array<string, array<string, mixed>>  $rows  locale => field => value
     * @param  list<string>  $fields
     * @param  array<string, string>  $folded  source field => folded column
     */
    public function write(Model&Translatable $record, array $rows, array $fields, array $folded = [], bool $withSlugs = false): void
    {
        // The main language is written first, so a language saved together with its source is not sent back to review.
        $default = $this->locales->default()->code;

        if (array_key_exists($default, $rows)) {
            $rows = [$default => $rows[$default]] + $rows;
        }

        foreach ($rows as $locale => $row) {
            $locale = (string) $locale;
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                $this->clear($record, $locale, $withSlugs);

                continue;
            }

            $attributes = [];

            foreach ($fields as $field) {
                $value = $row[$field] ?? null;
                $attributes[$field] = is_string($value) && $value !== '' ? $value : null;
            }

            foreach ($folded as $source => $target) {
                $attributes[$target] = $this->text->fold((string) $attributes[$source], $locale);
            }

            $this->store($record, $locale, $row, $attributes, $fields);

            if ($withSlugs) {
                $desired = isset($row['slug']) && is_string($row['slug']) && $row['slug'] !== '' ? $row['slug'] : null;
                $this->slugs->assign($record, $locale, $name, $desired);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $fields
     */
    private function store(Model&Translatable $record, string $locale, array $row, array $attributes, array $fields): void
    {
        if (! $record instanceof ReviewableTranslations) {
            $record->setTranslation($locale, $attributes);

            return;
        }

        $current = $record->translation($locale);
        $attributes = $this->review->apply($row, $locale, $current, $attributes);
        $changed = $current instanceof Model && $this->review->textChanged($current, $attributes, $fields);
        $saved = $record->setTranslation($locale, $attributes);

        if ($this->review->approves($row)) {
            // The person and the moment a waiting assistant text went live stay on record (MSF-30).
            $this->audit->record('content', 'ai_draft_approved', 'AI draft approved', ['model' => class_basename($record), 'key' => $record->getKey(), 'locale' => $locale], $record);
        }

        if (! $changed) {
            return;
        }

        $table = $saved->getTable();
        $foreignKey = $record->getForeignKey();
        $recordId = (int) $record->getKey();

        $this->review->track($table, $foreignKey, $recordId, $locale);
        $record->unsetRelation('translations');
    }

    private function clear(Model&Translatable $record, string $locale, bool $withSlugs): void
    {
        if (! $record->hasTranslation($locale)) {
            return;
        }

        // The default language is the fallback and the source of every other one; it can be changed, never removed (KAT-37).
        if ($locale === $this->locales->default()->code) {
            throw CatalogRuleException::defaultTranslationRequired($locale);
        }

        $record->removeTranslation($locale);

        if ($withSlugs) {
            $this->slugs->release($record, $locale);
        }
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, array<string, mixed>> locale => field => value, ready for the form
     */
    public function read(?Translatable $record, array $fields, bool $withSlugs = false): array
    {
        $rows = [];

        $fields = [...$fields, ...$this->review->formFields($record)];

        foreach ($this->locales->codes() as $code) {
            foreach ($fields as $field) {
                $rows[$code][$field] = $record?->translated($field, $code);
            }

            if ($withSlugs && $record instanceof Model) {
                $rows[$code]['slug'] = $this->slugs->slugOf($record, $code);
            }
        }

        return $rows;
    }
}
