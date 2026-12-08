<?php

declare(strict_types=1);

namespace App\Services\Seo\Llms;

use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\LlmsHeader;
use App\Services\Seo\LlmsIndex;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\GeneralSettings;
use App\Settings\IntegrationSettings;

/**
 * /llms.txt (llmstxt.org, AI-11…AI-15): one title, the summary and contact lines in the default language, then one `##` section
 * per language and content group (default language first, then the languages' order), each entry linking the Markdown mirror when
 * it answers and the page otherwise, with a short description. The legal documents of every language sit under `## Optional`.
 */
final readonly class LlmsTxtDocument
{
    /** The llms.txt convention names the secondary section `Optional`; it is a format keyword, not UI text, so it is not translated. */
    private const string OPTIONAL_HEADING = 'Optional';

    private const array SECTION_LABELS = [
        'cornerstone' => 'mirror_content.cornerstone', 'categories' => 'mirror_content.categories', 'products' => 'mirror.products',
        'guides' => 'mirror_content.guides', LlmsIndex::POSTS_SECTION => 'mirror_content.posts', 'pages' => 'mirror_content.pages',
    ];

    public function __construct(private Locales $locales, private GeneralSettings $general, private ContentUrl $urls, private MarkdownMirror $mirror, private LlmsIndex $index, private LlmsHeader $header, private SeoMetaResolver $resolver, private IntegrationSettings $integrations) {}

    public function render(): string
    {
        $default = $this->locales->default()->code;
        $lines = ['# '.$this->general->brand_name, '', ...$this->header->lines($default)];
        array_pop($lines);
        $optional = [];

        foreach (LlmsLocales::ordered($this->locales, $this->resolver) as $locale) {
            foreach ($this->index->sections($locale->code) as $section => $entries) {
                $entryLines = array_map(fn (array $entry): string => $this->line($entry, $locale->code), $entries);

                if ($section === LlmsIndex::OPTIONAL_SECTION) {
                    $optional = [...$optional, ...$entryLines];

                    continue;
                }

                $lines = [...$lines, '', '## '.$locale->name.' — '.__(self::SECTION_LABELS[$section], [], $locale->code), ...$entryLines];
            }
        }

        // The open API is announced where AI agents look first (API-06).
        if ($this->integrations->public_api_enabled) {
            $optional[] = '- [API]('.rtrim($this->general->site_url, '/').'/.well-known/api-catalog)';
        }

        if ($optional !== []) {
            $lines = [...$lines, '', '## '.self::OPTIONAL_HEADING, ...$optional];
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array{name: string, slug: string, description: string|null}  $entry
     */
    private function line(array $entry, string $locale): string
    {
        $url = $this->mirror->for($entry['slug'], $locale) === null ? $this->urls->absolute($entry['slug'], $locale) : $this->mirror->url($entry['slug'], $locale);

        return '- ['.$entry['name'].']('.$url.')'.($entry['description'] === null ? '' : ': '.$entry['description']);
    }
}
