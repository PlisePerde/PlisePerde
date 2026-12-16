<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Services\Content\RichText;
use App\Services\Seo\MarkdownEscape;

/**
 * The section headings of a legal text (YSL-26): the documents were typed with their title and section lines as capital-letter
 * paragraphs ("1. ÜRETİM VE TESLİM SÜRESİ", "MADDE 1 – TARAFLAR"), so a reader and a search engine saw no headings. A line that
 * stands alone, holds no small letter and is short is shown as a heading; its words stay exactly as approved. A published text is
 * never changed (its body is locked in the database), so the heading is made when the page and its mirror are drawn.
 */
final class LegalSectionHeadings
{
    /** A longer capital-letter line is a sentence written in capitals, not a heading. */
    private const int MAX_LENGTH = 120;

    /** At least this many capital letters, so a lone code such as "A)" is not taken for a heading. */
    private const int MIN_CAPITALS = 3;

    /**
     * Cleaned HTML of the legal text with its heading lines marked: the first one is the document's own title (`h2`), each later one
     * a section under it (`h3`), so the page reads h1 (page), h2 (document), h3 (sections).
     */
    public function mark(?string $body): string
    {
        $html = RichText::clean($body);
        $found = 0;
        $heading = static function (string $words) use (&$found): string {
            $level = $found++ === 0 ? 'h2' : 'h3';

            return '<'.$level.'>'.trim($words).'</'.$level.'>';
        };

        // A text that opens with its title as a bare line before the first paragraph (installation, order and site terms).
        $html = (string) preg_replace_callback('~\A([^<\n]+)(?=\n|<|\z)~u', fn (array $line): string => $this->isHeading($line[1]) ? $heading($line[1]) : $line[0], $html, 1);

        return (string) preg_replace_callback('~<p>((?:(?!</?p\b|<br).)*?)</p>~su', fn (array $paragraph): string => $this->isHeading($paragraph[1]) ? $heading($paragraph[1]) : $paragraph[0], $html);
    }

    /**
     * The same text for the Markdown mirror (AGENTS.md rule 16): each `h2` and `h3` is a Markdown heading, the text between them keeps
     * its paragraphs, line breaks and links as before.
     */
    public function markdown(?string $body, string $siteUrl): string
    {
        $parts = preg_split('~(<h[23]>.*?</h[23]>)~su', $this->mark($body), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $blocks = array_map(
            static fn (string $part): string => preg_match('~\A<h([23])>(.*)</h\1>\z~su', $part, $heading) === 1
                ? str_repeat('#', (int) $heading[1]).' '.MarkdownEscape::inline(RichText::plain($heading[2]))
                : trim(RichText::markdown($part, $siteUrl, true)),
            $parts,
        );

        return implode("\n\n", array_filter($blocks, static fn (string $block): bool => $block !== ''));
    }

    private function isHeading(string $html): bool
    {
        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $text !== ''
            && mb_strlen($text) <= self::MAX_LENGTH
            && preg_match('/\p{Ll}/u', $text) === 0
            && preg_match_all('/\p{Lu}/u', $text) >= self::MIN_CAPITALS;
    }
}
