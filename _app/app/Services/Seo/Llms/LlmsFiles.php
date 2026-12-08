<?php

declare(strict_types=1);

namespace App\Services\Seo\Llms;

use App\Models\Locale;
use App\Services\Localization\Locales;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\GeneralSettings;

/**
 * Where the llms files of every language live (ADR-0788, AI-12): the default language answers at the root (`/llms.txt`,
 * `/llms-full.txt`), every other indexable language under its code (`/en/llms.txt`). Each file names its own sitemap and the files
 * of the other languages, so a crawler that found one of them finds all.
 */
final readonly class LlmsFiles
{
    public const string TEXT = 'llms.txt';

    public const string FULL = 'llms-full.txt';

    public function __construct(private Locales $locales, private SeoMetaResolver $resolver, private GeneralSettings $general) {}

    /**
     * Whether the language has llms files: an active, indexable language (AI-14).
     */
    public function exists(string $locale): bool
    {
        return LlmsLocales::ordered($this->locales, $this->resolver)->contains(static fn (Locale $listed): bool => $listed->code === $locale);
    }

    public function url(string $locale, string $file = self::TEXT): string
    {
        return $this->base($locale).'/'.$file;
    }

    public function sitemapUrl(string $locale): string
    {
        return $this->base($locale).'/sitemap.xml';
    }

    /**
     * The lines that close the content sections of a file: its own sitemap, then the llms files of every other language.
     *
     * @return list<string>
     */
    public function lines(string $locale): array
    {
        $lines = ['', '## '.__('llms.sitemap', [], $locale), '- ['.'sitemap.xml'.']('.$this->sitemapUrl($locale).')'];
        $others = LlmsLocales::ordered($this->locales, $this->resolver)->reject(static fn (Locale $other): bool => $other->code === $locale);

        if ($others->isEmpty()) {
            return $lines;
        }

        $lines = [...$lines, '', '## '.__('llms.languages', [], $locale)];

        foreach ($others as $other) {
            $lines[] = '- ['.$other->name.']('.$this->url($other->code).')';
            $lines[] = '- ['.$other->name.' — '.self::FULL.']('.$this->url($other->code, self::FULL).')';
        }

        return $lines;
    }

    private function base(string $locale): string
    {
        return rtrim($this->general->site_url, '/').($locale === $this->locales->default()->code ? '' : '/'.$locale);
    }
}
