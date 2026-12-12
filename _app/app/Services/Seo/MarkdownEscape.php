<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Text typed by people (a title, a setting, a customer's question) must not turn into markup in the Markdown files that AI agents read:
 * a raw tag, a link or a heading hidden in it would be read as an instruction (AI-04).
 */
final class MarkdownEscape
{
    /**
     * Makes a raw HTML tag, comment or declaration literal text; the files hold no HTML of their own, so every `<` that opens one is escaped.
     */
    public static function html(string $text): string
    {
        return (string) preg_replace('/(?<!\\\\)<(?=[a-zA-Z\/!?])/', '\\<', $text);
    }

    /**
     * One line of customer text: no tag, link, emphasis, code span or heading start survives as markup.
     */
    public static function inline(string $text): string
    {
        $escaped = (string) preg_replace('/([\\\\`*_\[\]<>])/', '\\\\$1', $text);

        return (string) preg_replace('/^(\s*)([#+\-=])/u', '$1\\\\$2', $escaped);
    }
}
