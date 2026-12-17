<?php

declare(strict_types=1);

namespace App\Services\Seo\Llms;

use App\Services\Localization\TurkishText;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\LlmsHeader;
use App\Services\Seo\LlmsIndex;
use App\Services\Seo\MarkdownEscape;
use App\Services\Seo\MarkdownMirror;
use App\Settings\GeneralSettings;
use App\Settings\IntegrationSettings;

/**
 * /llms.txt and /{locale}/llms.txt (llmstxt.org, AI-11…AI-15, ADR-0788): one file per language. One title, the summary and contact
 * lines in the file's language, then one `##` section per content group, each entry linking the Markdown mirror when it answers
 * and the page otherwise, with a short description. The file's own sitemap and the llms files of the other languages follow, and
 * the legal documents of the language sit under `## Optional`.
 */
final readonly class LlmsTxtDocument
{
    /** The llms.txt convention names the secondary section `Optional`; it is a format keyword, not UI text, so it is not translated. */
    private const string OPTIONAL_HEADING = 'Optional';

    private const array SECTION_LABELS = [
        'cornerstone' => 'mirror_content.cornerstone', 'categories' => 'mirror_content.categories', 'products' => 'mirror.products',
        'guides' => 'mirror_content.guides', LlmsIndex::POSTS_SECTION => 'mirror_content.posts', 'pages' => 'mirror_content.pages',
    ];

    public function __construct(private GeneralSettings $general, private ContentUrl $urls, private MarkdownMirror $mirror, private LlmsIndex $index, private LlmsHeader $header, private LlmsFiles $files, private IntegrationSettings $integrations) {}

    public function render(string $locale): string
    {
        $lines = ['# '.$this->general->brand_name, '', ...$this->header->lines($locale)];
        array_pop($lines);
        $optional = [];

        foreach ($this->index->sections($locale) as $section => $entries) {
            $entryLines = array_map(fn (array $entry): string => $this->line($entry, $locale), $entries);

            if ($section === LlmsIndex::OPTIONAL_SECTION) {
                $optional = $entryLines;

                continue;
            }

            $lines = [...$lines, '', '## '.__(self::SECTION_LABELS[$section], [], $locale), ...$entryLines];
        }

        $lines = [...$lines, ...$this->files->lines($locale)];

        // The open API is announced where AI agents look first (API-06).
        if ($this->integrations->public_api_enabled) {
            $optional[] = '- [API]('.rtrim($this->general->site_url, '/').'/.well-known/api-catalog)';
        }

        if ($optional !== []) {
            $lines = [...$lines, '', '## '.self::OPTIONAL_HEADING, ...$optional];
        }

        return MarkdownEscape::html(implode("\n", $lines))."\n";
    }

    /**
     * @param  array{name: string, slug: string, description: string|null, brand?: true, blogCategory?: true}  $entry
     */
    private function line(array $entry, string $locale): string
    {
        $url = match (true) {
            isset($entry['blogCategory']) => $this->mirror->hasBlogCategory($entry['slug'], $locale) ? $this->mirror->blogCategoryUrl($entry['slug'], $locale) : $this->urls->blogCategoryAbsolute($entry['slug'], $locale),
            isset($entry['brand']) => $this->mirror->hasBrand($entry['slug'], $locale) ? $this->mirror->brandUrl($entry['slug'], $locale) : $this->urls->brandAbsolute($entry['slug'], $locale),
            // has() answers without building the mirror: building every mirror here made a cold llms.txt take tens of seconds.
            ! $this->mirror->has($entry['slug'], $locale) => $this->urls->absolute($entry['slug'], $locale),
            default => $this->mirror->url($entry['slug'], $locale),
        };

        $description = $this->withoutName($entry['description'], $entry['name'], $locale);

        return '- ['.MarkdownEscape::inline($entry['name']).']('.$url.')'.($description === null ? '' : ': '.$description);
    }

    /**
     * A description that opens with the entry's own name ("Düz Plise Perde: …", an SEO habit) loses that opening, because the link
     * already says it; the line would otherwise read "[Name](…): Name: …".
     */
    private function withoutName(?string $description, string $name, string $locale): ?string
    {
        $text = app(TurkishText::class);

        if ($description === null || ! str_starts_with($text->lower($description, $locale), $text->lower($name, $locale))) {
            return $description;
        }

        $rest = ltrim(mb_substr($description, mb_strlen($name)), " \t:;,.-–—|");

        return $rest === '' ? null : $text->upper(mb_substr($rest, 0, 1), $locale).mb_substr($rest, 1);
    }
}
