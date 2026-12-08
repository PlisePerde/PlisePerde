<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Support\Facades\DB;

/**
 * Translations that are shorter than the main language: fewer headings, paragraphs, list items, table rows, links, blocks or
 * questions, or a missing language or search field the main language has. Read only. A short translation is not a missing key,
 * so the language file audit cannot see it.
 */
final readonly class TranslationParity
{
    public function __construct(private Locales $locales) {}

    /**
     * @return list<array{record: string, locale: string, measure: string, source: int, translation: int}>
     */
    public function findings(): array
    {
        return [...$this->documents('post', 'post_translations', 'post_id'), ...$this->documents('page', 'page_translations', 'page_id'), ...$this->searchFields()];
    }

    /**
     * @return list<array{record: string, locale: string, measure: string, source: int, translation: int}>
     */
    private function documents(string $type, string $table, string $key): array
    {
        $main = $this->locales->default()->code;
        $texts = [];

        foreach (DB::table($table)->get([$key, 'locale', 'title', 'content_blocks']) as $row) {
            $texts[(int) $row->{$key}][(string) $row->locale] = $this->measures((string) $row->content_blocks);
        }

        $questions = [];

        foreach (DB::table('seo_metadata')->whereNotNull($key)->whereNotNull('faq')->get([$key, 'locale', 'faq']) as $row) {
            $questions[(int) $row->{$key}][(string) $row->locale] = count((array) json_decode((string) $row->faq, true));
        }

        $findings = [];

        foreach ($texts as $id => $languages) {
            if (! isset($languages[$main])) {
                continue;
            }

            $name = $type.' '.(DB::table('slugs')->where($key, $id)->where('locale', $main)->value('slug') ?? '#'.$id);
            $source = $languages[$main] + ['search questions' => $questions[$id][$main] ?? 0];

            foreach ($this->locales->codes() as $locale) {
                if ($locale === $main) {
                    continue;
                }

                $translation = ($languages[$locale] ?? []) + ['search questions' => $questions[$id][$locale] ?? 0];

                foreach ($source as $measure => $count) {
                    if (($translation[$measure] ?? 0) < $count) {
                        $findings[] = ['record' => $name, 'locale' => $locale, 'measure' => $measure, 'source' => $count, 'translation' => $translation[$measure] ?? 0];
                    }
                }
            }
        }

        return $findings;
    }

    /**
     * @return array<string, int>
     */
    private function measures(string $document): array
    {
        $blocks = json_decode($document, true)['blocks'] ?? [];
        $blocks = is_array($blocks) ? $blocks : [];
        $count = ['blocks' => count($blocks), 'headings' => 0, 'paragraphs' => 0, 'list items' => 0, 'table rows' => 0, 'links' => 0, 'questions' => 0];

        foreach ($blocks as $block) {
            $text = is_string($block['text'] ?? null) ? $block['text'] : '';

            match ($block['type'] ?? null) {
                'heading' => $count['headings']++,
                'paragraph' => $count['paragraphs']++,
                'list' => $count['list items'] += count((array) $block['items']),
                'table' => $count['table rows'] += count((array) $block['rows']),
                'faq' => $count['questions'] += count((array) $block['items']),
                default => null,
            };

            $count['list items'] += substr_count($text, '<li>');
            $count['links'] += substr_count($text, '<a ');
        }

        return $count;
    }

    /**
     * @return list<array{record: string, locale: string, measure: string, source: int, translation: int}>
     */
    private function searchFields(): array
    {
        $main = $this->locales->default()->code;
        $findings = [];

        foreach (['category_id' => 'category', 'post_id' => 'post', 'page_id' => 'page', 'product_id' => 'product'] as $key => $type) {
            $rows = DB::table('seo_metadata')->whereNotNull($key)->get([$key, 'locale', 'meta_title', 'meta_description'])->groupBy($key);

            foreach ($rows as $id => $languages) {
                $source = $languages->firstWhere('locale', $main);

                if ($source === null) {
                    continue;
                }

                $name = $type.' '.(DB::table('slugs')->where($key, $id)->where('locale', $main)->value('slug') ?? '#'.$id);

                foreach ($this->locales->codes() as $locale) {
                    foreach (['meta_title' => 'search title', 'meta_description' => 'search description'] as $column => $measure) {
                        if ($locale !== $main && filled($source->{$column}) && blank($languages->firstWhere('locale', $locale)?->{$column})) {
                            $findings[] = ['record' => $name, 'locale' => $locale, 'measure' => $measure, 'source' => 1, 'translation' => 0];
                        }
                    }
                }
            }
        }

        return $findings;
    }
}
