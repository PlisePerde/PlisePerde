<?php

declare(strict_types=1);

namespace App\Data\Seo;

/**
 * The resolved head values of one page: what the layout prints, in the order of the contract (SEO-01, SEO-02).
 * The X/Twitter values are only set when the editor overrode them; otherwise the network reads the Open Graph tags (SEO-31).
 */
final readonly class SeoMeta
{
    /**
     * @param  array<string, mixed>|null  $schemaOverride  hand-written JSON-LD fragment merged into the page graph
     * @param  list<array{question: string, answer: string}>  $faq  the questions of the SEO panel the page shows and marks up (SD-52)
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public string $robots,
        public ?string $canonicalOverride,
        public string $ogTitle,
        public ?string $ogDescription,
        public ?ShareImage $ogImage,
        public string $twitterCard,
        public ?string $twitterTitle,
        public ?string $twitterDescription,
        public ?ShareImage $twitterImage,
        public bool $includeInSitemap,
        public bool $markdownMirrorEnabled,
        public bool $includeInLlmsTxt,
        public ?string $focusKeyword,
        public ?array $schemaOverride,
        public array $faq,
    ) {}
}
