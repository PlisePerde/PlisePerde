<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * Texts of the language suggestion band, one entry per active language other than the page language, each written in
 * that language itself (CEV-36). The result holds nothing about the visitor, so it is the same for every copy of a page
 * and safe inside the full-page cache; the browser picks the entry that matches its own language (CEV-38).
 */
final readonly class LocaleSuggestions
{
    public function __construct(private Locales $locales) {}

    /**
     * @return array<string, array{tag: string, page: string, action: string, close: string, label: string}>
     */
    public function options(string $current): array
    {
        $options = [];

        foreach ($this->locales->active() as $locale) {
            if ($locale->code === $current) {
                continue;
            }

            $options[$locale->code] = [
                'tag' => $locale->language_tag,
                'page' => (string) __('locale_suggestion.page', [], $locale->code),
                'action' => (string) __('locale_suggestion.action', [], $locale->code),
                'close' => (string) __('locale_suggestion.close', [], $locale->code),
                'label' => (string) __('locale_suggestion.label', [], $locale->code),
            ];
        }

        return $options;
    }

    /**
     * The `data-options` attribute value: JSON, escaped for an HTML attribute by the template.
     */
    public function attribute(string $current): string
    {
        return json_encode($this->options($current), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
