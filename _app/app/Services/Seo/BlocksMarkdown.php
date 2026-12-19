<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Content\RichText;
use App\Settings\GeneralSettings;

/**
 * The block document of a CMS page or blog post (PageBlocks; the contact card is settings data and is not repeated here) as Markdown for the mirror.
 */
final class BlocksMarkdown
{
    /**
     * @param  array<int, mixed>  $blocks
     */
    public static function render(array $blocks): string
    {
        $parts = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $part = match ($block['type'] ?? null) {
                'heading' => str_repeat('#', min(6, max(2, (int) ($block['level'] ?? 2)))).' '.self::line($block['text'] ?? ''),
                'paragraph' => self::rich($block['text'] ?? ''),
                'list' => self::list($block),
                'faq' => self::faq($block),
                'table' => self::captionedTable($block),
                'image' => self::line($block['caption'] ?? ''),
                'image_text' => trim((isset($block['title']) ? '## '.self::line($block['title'])."\n\n" : '').self::rich($block['text'] ?? '')),
                default => '',
            };

            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return implode("\n\n", $parts);
    }

    /**
     * The blocks with every heading one level down, for a text that sits under a heading of its own in the mirror (the gallery guide).
     *
     * @param  array<int, mixed>  $blocks
     * @return list<mixed>
     */
    public static function lowered(array $blocks): array
    {
        return array_values(array_map(static fn (mixed $block): mixed => is_array($block) && ($block['type'] ?? null) === 'heading' ? ['level' => (int) ($block['level'] ?? 2) + 1] + $block : $block, $blocks));
    }

    /**
     * The blocks without their questions (the mirror prints those once, under its own heading): a heading that stands right before
     * a question block is that section's title and goes with it, so the heading does not appear twice.
     *
     * @param  array<int, mixed>  $blocks
     * @return list<mixed>
     */
    public static function withoutFaq(array $blocks): array
    {
        $blocks = array_values($blocks);
        $kept = [];

        foreach ($blocks as $index => $block) {
            $type = is_array($block) ? ($block['type'] ?? null) : null;
            $next = $blocks[$index + 1] ?? null;

            if ($type === 'faq' || ($type === 'heading' && is_array($next) && ($next['type'] ?? null) === 'faq')) {
                continue;
            }

            $kept[] = $block;
        }

        return $kept;
    }

    /**
     * A GitHub-flavoured Markdown table; a pipe inside a cell is escaped so it cannot add a column.
     *
     * @param  array<int|string, mixed>  $header
     * @param  array<int|string, mixed>  $rows
     */
    public static function table(array $header, array $rows): string
    {
        $row = static fn (array $cells): string => '| '.implode(' | ', array_map(static fn (mixed $cell): string => str_replace('|', '\\|', self::line($cell)), $cells)).' |';

        return $header === [] || $rows === [] ? '' : implode("\n", [$row($header), $row(array_fill(0, count($header), '---')), ...array_map(static fn (mixed $cells): string => $row((array) $cells), array_values($rows))]);
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private static function list(array $block): string
    {
        $lines = [];

        foreach (array_values((array) ($block['items'] ?? [])) as $index => $item) {
            $text = self::line(is_array($item) ? ($item['text'] ?? '') : $item);

            if ($text !== '') {
                $lines[] = (($block['ordered'] ?? false) ? ($index + 1).'. ' : '- ').$text;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private static function faq(array $block): string
    {
        $parts = [];

        foreach ((array) ($block['items'] ?? []) as $item) {
            if (is_array($item) && isset($item['question'], $item['answer'])) {
                $parts[] = '### '.self::line($item['question'])."\n\n".self::rich($item['answer']);
            }
        }

        return implode("\n\n", $parts);
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private static function captionedTable(array $block): string
    {
        $table = self::table((array) ($block['columns'] ?? []), (array) ($block['rows'] ?? []));
        $caption = self::line($block['caption'] ?? '');

        return $table === '' || $caption === '' ? $table : $caption."\n\n".$table;
    }

    private static function line(mixed $text): string
    {
        return is_string($text) ? trim((string) preg_replace('/\s+/u', ' ', RichText::plain($text))) : '';
    }

    /**
     * Rich text (paragraph, answer, picture text) keeps its paragraph breaks; a link stays a link and a list item a `- ` item, so a
     * list written inside a text reads as a list in the mirror as well.
     */
    private static function rich(mixed $text): string
    {
        if (! is_string($text)) {
            return '';
        }

        return stripos($text, '<a ') === false && stripos($text, '<li') === false ? RichText::plain($text) : RichText::markdown($text, app(GeneralSettings::class)->site_url);
    }
}
