<?php

declare(strict_types=1);

namespace App\Services\Seo\Llms;

use App\Models\Locale;
use App\Services\Localization\Locales;
use App\Services\Seo\LlmsHeader;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;

/**
 * The Agentic Resource Discovery manifest (ARD v0.91 §5.1, AI-35): `/.well-known/ard.json` and `/.well-known/ai-catalog.json` list the
 * shop's llms.txt files, one entry per language that has them. Every word comes from data the shop already keeps, so no new text is
 * written for agents: the brand name, the llms.txt summary and the home page's questions from the SEO panel (seo.{locale}.faq).
 */
final readonly class ArdManifest
{
    public const string SPEC_VERSION = '0.91';

    public const string MEDIA_TYPE = 'application/ai-catalog+json';

    private const int MAX_QUERIES = 5;

    public function __construct(private GeneralSettings $general, private Locales $locales, private SeoMetaResolver $resolver, private LlmsFiles $files, private LlmsHeader $header) {}

    /**
     * @return array{specVersion: string, host: array{displayName: string, identifier: string, documentationUrl: string}, entries: list<array<string, mixed>>}
     */
    public function document(): array
    {
        $default = $this->locales->default()->code;

        return [
            'specVersion' => self::SPEC_VERSION,
            'host' => [
                'displayName' => $this->general->brand_name,
                'identifier' => rtrim($this->general->site_url, '/').'/',
                'documentationUrl' => $this->files->url($default),
            ],
            'entries' => array_values(LlmsLocales::ordered($this->locales, $this->resolver)
                ->map(fn (Locale $locale): array => $this->entry($locale->code))
                ->all()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(string $locale): array
    {
        $entry = [
            'identifier' => 'urn:air:'.$this->publisher().':llms/'.$locale,
            'displayName' => $this->general->brand_name.' — '.LlmsFiles::TEXT.' ('.$locale.')',
            'type' => 'text/markdown',
            'url' => $this->files->url($locale),
            'description' => $this->header->summary($locale),
            'representativeQueries' => $this->queries($locale),
            'tags' => [$locale],
        ];

        return array_filter($entry, static fn (mixed $value): bool => $value !== '' && $value !== []);
    }

    /**
     * The first questions of the home page's FAQ in this language (seo.{locale}.faq), the ones a visitor asks about the shop.
     *
     * @return list<string>
     */
    private function queries(string $locale): array
    {
        $faq = $this->resolver->faqOf($this->resolver->row(SeoTarget::route(SeoTarget::ROUTE_HOME), $locale));

        return array_slice(array_map(static fn (array $item): string => $item['question'], $faq), 0, self::MAX_QUERIES);
    }

    /**
     * The `<publisher>` part of the ARD identifier (Appendix C): the shop's own host, as the site address setting spells it
     * (a host name is lowercase there), without `www.`.
     */
    private function publisher(): string
    {
        return (string) preg_replace('/^www\./', '', (string) parse_url($this->general->site_url, PHP_URL_HOST));
    }
}
