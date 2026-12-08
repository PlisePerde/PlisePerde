<?php

declare(strict_types=1);

namespace App\Services\Content\Revisions;

use App\Services\Legal\TextLineDiff;
use App\Services\Localization\LanguageLabel;

/**
 * What differs between a saved version and the content now, language by language, as lines a person can read.
 */
final class RevisionComparison
{
    public const string HEADING = 'heading';

    /**
     * @param  array{v: int, translations: array<string, array<string, mixed>>}  $version
     * @param  array{v: int, translations: array<string, array<string, mixed>>}  $current
     * @return list<array{type: string, text: string}> `removed` stands only in the version, `added` only in the content now
     */
    public function lines(array $version, array $current): array
    {
        $rows = [];
        $locales = array_keys($version['translations'] + $current['translations']);
        sort($locales);

        foreach ($locales as $locale) {
            $changed = array_values(array_filter(
                TextLineDiff::compare($this->text($version['translations'][$locale] ?? []), $this->text($current['translations'][$locale] ?? [])),
                static fn (array $row): bool => $row['type'] !== TextLineDiff::SAME,
            ));

            if ($changed !== []) {
                $rows[] = ['type' => self::HEADING, 'text' => LanguageLabel::of($locale, app()->getLocale())];
                array_push($rows, ...$changed);
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $translation
     */
    private function text(array $translation): string
    {
        $lines = [];

        foreach (['title', 'summary', 'slug', 'is_ready'] as $field) {
            if (array_key_exists($field, $translation)) {
                $lines[] = __('content_followups.revisions.fields.'.$field).': '.$this->value($translation[$field]);
            }
        }

        foreach (array_values((array) ($translation['blocks'] ?? [])) as $index => $block) {
            $block = (array) $block;
            $label = (string) __('content_followups.revisions.block', ['number' => $index + 1, 'type' => __('content_followups.revisions.types.'.($block['type'] ?? 'unknown'))]);
            $lines[] = $label;

            foreach ($this->flatten(array_diff_key($block, ['type' => true])) as $path => $value) {
                $lines[] = $label.' · '.$path.': '.$value;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<string, string>
     */
    private function flatten(array $values, string $prefix = ''): array
    {
        $flat = [];

        foreach ($values as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat += $this->flatten($value, $path);
            } else {
                $flat[$path] = $this->value($value);
            }
        }

        return $flat;
    }

    private function value(mixed $value): string
    {
        if (is_bool($value)) {
            return (string) __('content_followups.revisions.'.($value ? 'yes' : 'no'));
        }

        // One line per value, so the comparison keeps one value on one line.
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }
}
