<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\BlogIndexText;
use App\Services\Cache\CacheVersions;
use App\Services\Localization\Locales;

/**
 * The words of the blog index and of the category pages that an editor writes (spec 093): the introduction, the trust block and the one
 * next step, per language, and the guide below the blog list (`lower_text`, rich text cleaned by `RichText::store`). A part that is empty
 * is left out of the page.
 *
 * @phpstan-type Texts array{intro: ?string, trust_title: ?string, trust_text: ?string, cta_title: ?string, cta_text: ?string, cta_label: ?string, cta_url: ?string, lower_text: ?string}
 */
final class BlogPageTexts
{
    /** The fields an editor writes, in the order of the form. */
    public const array FIELDS = ['intro', 'trust_title', 'trust_text', 'cta_title', 'cta_text', 'cta_label', 'cta_url', 'lower_text'];

    /** @var array<string, Texts> */
    private array $loaded = [];

    public function __construct(private Locales $locales, private CacheVersions $versions) {}

    /**
     * What the editor has written, for the form: one entry per language that has a row.
     *
     * @return array<string, array<string, string>>
     */
    public function state(): array
    {
        $state = [];

        foreach (BlogIndexText::query()->get() as $row) {
            $state[$row->locale] = [];

            foreach (self::FIELDS as $field) {
                $state[$row->locale][$field] = (string) $row->getAttribute($field);
            }
        }

        return $state;
    }

    /**
     * Saves the words of the languages named in the form; a language whose fields are all empty loses its row.
     *
     * @param  array<string, array<string, mixed>>  $byLocale  language code => field => text
     */
    public function save(array $byLocale): void
    {
        foreach ($this->locales->codes() as $locale) {
            if (! array_key_exists($locale, $byLocale)) {
                continue;
            }

            $values = [];

            foreach (self::FIELDS as $field) {
                $text = trim((string) ($byLocale[$locale][$field] ?? ''));
                $values[$field] = $text === '' ? null : ($field === 'lower_text' ? RichText::store($text) : $text);
            }

            if (array_filter($values, static fn (?string $value): bool => $value !== null) === []) {
                BlogIndexText::query()->where('locale', $locale)->delete();

                continue;
            }

            BlogIndexText::query()->updateOrCreate(['locale' => $locale], $values);
        }

        $this->loaded = [];
        $this->versions->bumpContentAfterCommit();
    }

    /**
     * @return Texts
     */
    public function for(string $locale): array
    {
        return $this->loaded[$locale] ??= $this->read($locale);
    }

    /**
     * The next step as a link, or null while its text, label or address is empty.
     *
     * @return array{title: ?string, text: string, label: string, url: string}|null
     */
    public function nextStep(string $locale): ?array
    {
        $texts = $this->for($locale);

        if (blank($texts['cta_text']) || blank($texts['cta_label']) || blank($texts['cta_url'])) {
            return null;
        }

        return ['title' => $texts['cta_title'], 'text' => (string) $texts['cta_text'], 'label' => (string) $texts['cta_label'], 'url' => (string) $texts['cta_url']];
    }

    /**
     * @return Texts
     */
    private function read(string $locale): array
    {
        $row = BlogIndexText::query()->where('locale', $locale)->first();
        $clean = static fn (?string $value): ?string => $value === null || trim($value) === '' ? null : trim($value);

        return [
            'intro' => $clean($row?->intro), 'trust_title' => $clean($row?->trust_title), 'trust_text' => $clean($row?->trust_text),
            'cta_title' => $clean($row?->cta_title), 'cta_text' => $clean($row?->cta_text), 'cta_label' => $clean($row?->cta_label), 'cta_url' => $clean($row?->cta_url),
            'lower_text' => blank(strip_tags((string) $row?->lower_text)) ? null : $clean($row?->lower_text),
        ];
    }
}
