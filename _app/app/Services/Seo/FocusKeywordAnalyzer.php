<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Settings\SeoSettings;

/**
 * The nine focus keyword checks of the SEO panel (docs/07-seo-geo/seo.md §3.2). Pure text in, pass/fail out; it never changes
 * content and never blocks publishing. Comparison is folded (case and accents) with the language's own case rules, so
 * "Işık" matches "ışık".
 */
final readonly class FocusKeywordAnalyzer
{
    public const int TITLE_MAX = 60;

    public const int DESCRIPTION_MIN = 140;

    public const int DESCRIPTION_MAX = 160;

    /** @var list<string> check keys in the order of the documented table */
    public const array CHECKS = ['in_title', 'in_description', 'in_slug', 'in_h1', 'in_intro', 'in_image_alt', 'unique_keyword', 'content_length', 'has_inbound_links'];

    private const int INTRO_CHARACTERS = 400;

    public function __construct(private SeoSettings $seo) {}

    /**
     * @param  string  $pageType  key of `seo.min_content_words` (product, category, blog); other types skip the length floor
     * @param  list<string>  $imageAlts  alt texts of the page's images
     * @param  bool  $keywordUsedElsewhere  another page of the same language already targets this keyword
     * @return array<string, bool> check key => passed; empty when no keyword is set
     */
    public function analyze(?string $keyword, string $locale, string $title, ?string $description, ?string $slug, string $h1, string $body, array $imageAlts, string $pageType, bool $keywordUsedElsewhere, int $inboundLinks): array
    {
        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            return [];
        }

        $needle = FoldedText::of($keyword, $locale);
        $contains = fn (string $haystack): bool => str_contains(FoldedText::of($haystack, $locale), $needle);
        $floor = new ContentLimits($this->seo)->floor($pageType);

        return [
            'in_title' => $contains($title),
            'in_description' => $contains((string) $description),
            'in_slug' => $slug !== null && $contains(str_replace('-', ' ', $slug)),
            'in_h1' => $contains($h1),
            'in_intro' => $contains(mb_substr(trim($body), 0, self::INTRO_CHARACTERS)),
            'in_image_alt' => array_any($imageAlts, static fn (string $alt): bool => $contains($alt)),
            'unique_keyword' => ! $keywordUsedElsewhere,
            'content_length' => ContentLimits::wordCount($body) >= $floor,
            'has_inbound_links' => $inboundLinks > 0,
        ];
    }
}
