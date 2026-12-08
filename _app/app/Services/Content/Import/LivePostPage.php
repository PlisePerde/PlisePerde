<?php

declare(strict_types=1);

namespace App\Services\Content\Import;

use App\Services\Content\RichBlocks;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * One blog post as the live site prints it in one language: texts, blocks, search tags, FAQ and the cover address. Parsing is
 * pure (no network, no database) so the importer and its tests share it.
 */
final readonly class LivePostPage
{
    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  list<array{question: string, answer: string}>  $faq
     */
    private function __construct(
        public string $title,
        public string $metaTitle,
        public string $metaDescription,
        public ?string $publishedAt,
        public ?string $coverUrl,
        public string $coverAlt,
        public array $blocks,
        public array $faq,
    ) {}

    public static function parse(string $html): self
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        $xpath = new DOMXPath($document);

        $schema = self::blogPosting($xpath);
        $title = self::text(self::first($xpath, '//h1'));
        $cover = self::first($xpath, '//meta[@property="og:image"]/@content')?->nodeValue;
        $coverAlt = self::first($xpath, '//img[@src="'.$cover.'" and @width="1200"]/@alt')?->nodeValue;

        return new self(
            title: $title,
            metaTitle: self::withoutSiteSuffix(self::text(self::first($xpath, '//title'))),
            metaDescription: (string) self::first($xpath, '//meta[@name="description"]/@content')?->nodeValue,
            publishedAt: is_string($schema['datePublished'] ?? null) ? $schema['datePublished'] : null,
            coverUrl: is_string($cover) && $cover !== '' ? $cover : null,
            coverAlt: trim($coverAlt ?? $title),
            blocks: self::blocks(self::first($xpath, '//div[contains(@class,"prose")]')),
            faq: self::faq($xpath),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function blogPosting(DOMXPath $xpath): array
    {
        foreach (self::all($xpath, '//script[@type="application/ld+json"]') as $script) {
            $data = json_decode((string) $script->textContent, true);

            if (is_array($data) && ($data['@type'] ?? null) === 'BlogPosting') {
                return $data;
            }
        }

        return [];
    }

    /**
     * Headings and paragraphs map one to one; a list stays a rich paragraph so bold terms survive; a table becomes a table block.
     *
     * @return list<array<string, mixed>>
     */
    private static function blocks(?\DOMNode $body): array
    {
        $blocks = [];

        foreach ($body instanceof \DOMNode ? $body->childNodes : [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $block = match ($node->tagName) {
                'h2', 'h3' => ['type' => 'heading', 'level' => $node->tagName === 'h3' ? 3 : 2, 'text' => self::text($node)],
                'p', 'ul', 'ol' => ['type' => 'paragraph', 'text' => self::inner($node, $node->tagName === 'p')],
                'table' => self::table($node),
                default => null,
            };

            if ($block !== null) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function table(DOMElement $table): ?array
    {
        $rows = [];

        foreach ($table->getElementsByTagName('tr') as $row) {
            $cells = [];

            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array($cell->tagName, ['th', 'td'], true)) {
                    $cells[] = self::text($cell);
                }
            }

            $rows[] = $cells;
        }

        $columns = array_shift($rows) ?? [];

        return RichBlocks::table(['columns' => $columns, 'rows' => $rows]);
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private static function faq(DOMXPath $xpath): array
    {
        foreach (self::all($xpath, '//script[@type="application/ld+json"]') as $script) {
            $data = json_decode((string) $script->textContent, true);

            if (is_array($data) && ($data['@type'] ?? null) === 'FAQPage') {
                return array_values(array_map(
                    static fn (array $item): array => ['question' => (string) $item['name'], 'answer' => (string) $item['acceptedAnswer']['text']],
                    array_filter((array) ($data['mainEntity'] ?? []), is_array(...)),
                ));
            }
        }

        return [];
    }

    private static function inner(DOMElement $element, bool $unwrap): string
    {
        $html = '';

        foreach ($element->childNodes as $child) {
            $html .= (string) $element->ownerDocument?->saveHTML($child);
        }

        return $unwrap ? trim($html) : trim((string) $element->ownerDocument?->saveHTML($element));
    }

    private static function text(?\DOMNode $node): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $node instanceof \DOMNode ? $node->textContent : ''));
    }

    private static function first(DOMXPath $xpath, string $query): ?\DOMNode
    {
        return self::all($xpath, $query)[0] ?? null;
    }

    /**
     * @return list<\DOMNode>
     */
    private static function all(DOMXPath $xpath, string $query): array
    {
        $nodes = [];

        foreach ($xpath->query($query) ?: [] as $node) {
            if ($node instanceof \DOMNode) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * "Page title | Site name": the site name is the title template's job, so only the page's own part is stored.
     */
    private static function withoutSiteSuffix(string $title): string
    {
        $position = mb_strrpos($title, ' | ');

        return $position === false ? $title : mb_substr($title, 0, $position);
    }
}
