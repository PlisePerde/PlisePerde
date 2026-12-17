<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The reading time of a list of content blocks (PageBlocks), in whole minutes at `blog.words_per_minute`: a blog post stores it, the
 * home page article shows it (spec 087 design.md, "Teknik Föy"). Only the words a reader reads count, not block types or levels.
 */
final class ReadingTime
{
    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    public static function minutes(array $blocks): int
    {
        $words = 0;

        foreach ($blocks as $block) {
            $words += self::words(self::text(array_diff_key($block, ['type' => 1, 'level' => 1, 'ordered' => 1])));
        }

        return max(1, (int) ceil($words / config()->integer('blog.words_per_minute')));
    }

    private static function text(mixed $value): string
    {
        return is_array($value) ? implode(' ', array_map(self::text(...), $value)) : (is_scalar($value) ? RichText::plain((string) $value) : '');
    }

    /**
     * Counts words in UTF-8 text, Turkish letters included (str_word_count works on bytes).
     */
    private static function words(string $text): int
    {
        return preg_match_all('/[\p{L}\p{N}]+/u', $text) ?: 0;
    }
}
