<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Services\Seo\TitleSeparator;

/**
 * A typed title template keeps the page's own title and uses only variables that are filled (CV-02). The home page has no
 * title of its own to keep. Its parts are set apart with the pipe only (ADR-0848).
 */
final class SeoTemplateRules
{
    private const string TITLE = '{title}';

    private const string HOME = 'home';

    /**
     * @param  array<mixed>  $templates  language => template
     */
    public static function acceptsLanguages(array $templates, bool $needsTitle = true): bool
    {
        return array_all($templates, static fn (mixed $template): bool => self::accepts((string) $template, $needsTitle));
    }

    /**
     * @param  array<mixed>  $byType  page type => template, or language => template
     */
    public static function acceptsPageTypes(array $byType): bool
    {
        return array_all($byType, static fn (mixed $templates, int|string $type): bool => in_array($type, config()->array('seo.title_page_types'), true)
            && self::acceptsLanguages(is_array($templates) ? $templates : [$templates], $type !== self::HOME));
    }

    private static function accepts(string $template, bool $needsTitle): bool
    {
        if (trim($template) === '') {
            return true;
        }

        preg_match_all('/\{[^{}]*\}/', $template, $used);

        return (! $needsTitle || str_contains($template, self::TITLE))
            && array_diff($used[0], config()->array('seo.title_variables')) === []
            && substr_count($template, '{') === count($used[0]) && substr_count($template, '}') === count($used[0])
            && ! TitleSeparator::templateUsesOther($template);
    }
}
