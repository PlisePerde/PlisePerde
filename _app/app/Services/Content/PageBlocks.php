<?php

declare(strict_types=1);

namespace App\Services\Content;

use InvalidArgumentException;

/**
 * The block document of a page (SCN-02): a version and a list of blocks. Only the known block types are kept and every
 * text is trimmed; headings, questions and list items are plain text, while paragraph and answer texts are RichText HTML (CK-023) cleaned to
 * its allow-list; the page view cleans each value again when it renders, and earlier plain texts still show as paragraphs.
 */
final class PageBlocks
{
    public const int VERSION = 1;

    public const int MAX_BYTES = 524288;

    public const array TYPES = ['heading', 'paragraph', 'list', 'faq', 'table', 'image', 'image_text', 'contact', 'video', 'download'];

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return array{v: int, blocks: list<array<string, mixed>>}
     */
    public static function document(array $blocks): array
    {
        $clean = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : $block;
            $normalised = match ($type) {
                'heading' => self::heading($data),
                'paragraph' => self::paragraph($data),
                'list' => self::list($data),
                'faq' => self::faq($data),
                'table' => RichBlocks::table($data),
                'image' => RichBlocks::image($data),
                'image_text' => RichBlocks::imageText($data),
                'contact' => RichBlocks::contact($data),
                'video' => FileBlocks::video($data),
                'download' => FileBlocks::download($data),
                default => null,
            };

            if ($normalised !== null) {
                $clean[] = $normalised;
            }
        }

        $document = ['v' => self::VERSION, 'blocks' => $clean];

        if (strlen(json_encode($document, JSON_THROW_ON_ERROR)) > self::MAX_BYTES) {
            throw new InvalidArgumentException('The page content is too large.');
        }

        return $document;
    }

    /**
     * @param  array<string, mixed>  $document
     * @return list<array{question: string, answer: string}>
     */
    public static function faqItems(array $document): array
    {
        $items = [];

        foreach ((array) ($document['blocks'] ?? []) as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'faq') {
                foreach ((array) $block['items'] as $item) {
                    $items[] = ['question' => (string) $item['question'], 'answer' => RichText::plain((string) $item['answer'])];
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function heading(array $data): ?array
    {
        $text = self::text($data['text'] ?? null);

        return $text === '' ? null : ['type' => 'heading', 'level' => (int) ($data['level'] ?? 2) === 3 ? 3 : 2, 'text' => $text];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function paragraph(array $data): ?array
    {
        $text = self::rich($data['text'] ?? null);

        return $text === '' ? null : ['type' => 'paragraph', 'text' => $text];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function list(array $data): ?array
    {
        $items = array_values(array_filter(array_map(static fn (mixed $item): string => self::text(is_array($item) ? ($item['text'] ?? null) : $item), (array) ($data['items'] ?? [])), static fn (string $item): bool => $item !== ''));

        return $items === [] ? null : ['type' => 'list', 'ordered' => (bool) ($data['ordered'] ?? false), 'items' => $items];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function faq(array $data): ?array
    {
        $items = [];

        foreach ((array) ($data['items'] ?? []) as $item) {
            $question = self::text(is_array($item) ? ($item['question'] ?? null) : null);
            $answer = self::rich(is_array($item) ? ($item['answer'] ?? null) : null);

            if ($question !== '' && $answer !== '') {
                $items[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $items === [] ? null : ['type' => 'faq', 'items' => $items];
    }

    private static function rich(mixed $value): string
    {
        return is_string($value) ? (string) RichText::store($value) : '';
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim(strip_tags($value)) : '';
    }

    /**
     * The paragraphs of the body, one per line, as the description fallback after the summary (SEO-11).
     *
     * @param  array<int|string, mixed>  $blocks
     */
    public static function bodyText(array $blocks): string
    {
        $paragraphs = [];

        foreach ($blocks as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'paragraph' && is_string($block['text'] ?? null)) {
                $paragraphs[] = RichText::plain($block['text']);
            }
        }

        return implode("\n\n", $paragraphs);
    }

    /**
     * The first numbered list of the body with the heading above it: the steps a how-to page walks through, word for word, so the
     * structured data repeats only what the page shows. Null while the page has no numbered list.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return array{name: string, steps: list<string>}|null
     */
    public static function firstSteps(array $blocks): ?array
    {
        $name = '';

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            if (($block['type'] ?? null) === 'heading' && is_string($block['text'] ?? null)) {
                $name = $block['text'];
            }

            if (($block['type'] ?? null) === 'list' && ($block['ordered'] ?? false) === true && $name !== '') {
                $steps = array_values(array_filter(array_map(static fn (mixed $item): string => RichText::plain((string) $item), (array) ($block['items'] ?? [])), static fn (string $step): bool => $step !== ''));

                return $steps === [] ? null : ['name' => $name, 'steps' => $steps];
            }
        }

        return null;
    }

    /**
     * The body cut at its headings, each heading with the blocks under it, for a page that draws its text as numbered cells (the
     * References page, spec 098). Null when the body does not start with a heading or a part has nothing under its heading: such a
     * text is drawn as it is written.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array{title: string, blocks: list<array<string, mixed>>}>|null
     */
    public static function headedParts(array $blocks): ?array
    {
        $titles = [];
        $bodies = [];

        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'heading' && is_string($block['text'] ?? null)) {
                $titles[] = $block['text'];
                $bodies[] = [];

                continue;
            }

            if ($titles === []) {
                return null;
            }

            $bodies[array_key_last($bodies)][] = $block;
        }

        if ($titles === [] || in_array([], $bodies, true)) {
            return null;
        }

        return array_map(static fn (string $title, array $body): array => ['title' => $title, 'blocks' => $body], $titles, $bodies);
    }
}
