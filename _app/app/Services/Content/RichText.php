<?php

declare(strict_types=1);

namespace App\Services\Content;

use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The one door for editor-authored rich text (CK-023): the Filament RichEditor stores HTML, which is cleaned to a short
 * allow-list (no inline style, no class, no comment, no script, only http/https/mailto/tel links) before it is stored and
 * again before it is shown. Only a link to another website carries rel="noopener noreferrer". Text written before the editor existed (plain lines, blank line between paragraphs) is
 * upgraded to paragraphs on read, so no earlier content is lost.
 */
final class RichText
{
    private const array ELEMENTS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'small', 'mark', 'code', 'pre', 'blockquote', 'hr', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'a', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'details', 'summary'];

    /** Wrappers a paste or the HTML view may bring: the tag goes, the words inside stay. */
    private const array UNWRAPPED = ['div', 'span', 'figure', 'figcaption', 'section', 'article', 'font', 'center'];

    private const array LINK_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * Safe HTML for storage and for output; plain legacy text becomes paragraphs.
     */
    public static function clean(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $html = self::looksLikeMarkup($value) ? $value : self::paragraphs($value);

        // The page has its own first heading, and the shop styles three levels below it.
        $html = (string) preg_replace(['~<(/?)h1(?=[\s>/])~i', '~<(/?)h[56](?=[\s>/])~i'], ['<$1h2', '<$1h4'], $html);

        return trim(self::markOutsideLinks(self::sanitizer()->sanitize($html)));
    }

    /**
     * Only a link to another website gets rel="noopener noreferrer": it must not reach this page through window.opener. A
     * link inside the site is a plain link, so the referrer of the visitor's own path stays (spec 096, G2).
     */
    private static function markOutsideLinks(string $html): string
    {
        // Without a booted application (a unit test) no address is the site's own.
        $siteHost = app()->bound('config') ? parse_url(config()->string('app.url'), PHP_URL_HOST) : null;

        return (string) preg_replace_callback(
            '~<a href="([^"]*)"~i',
            static function (array $match) use ($siteHost): string {
                $parts = parse_url(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $outside = is_array($parts)
                    && (strcasecmp($parts['scheme'] ?? '', 'http') === 0 || strcasecmp($parts['scheme'] ?? '', 'https') === 0)
                    && isset($parts['host'])
                    && strcasecmp($parts['host'], (string) $siteHost) !== 0;

                return $outside ? $match[0].' rel="noopener noreferrer"' : $match[0];
            },
            $html,
        );
    }

    /**
     * The value for a storage column: cleaned HTML, or null when no text is left.
     */
    public static function store(?string $value): ?string
    {
        $clean = self::clean($value);

        return self::plain($clean) === '' ? null : $clean;
    }

    /**
     * Cleaned HTML that Blade prints unescaped (it is already safe).
     */
    public static function render(?string $value): HtmlString
    {
        return new HtmlString(self::clean($value));
    }

    /**
     * Clean text for search, descriptions, structured data and the llms/Markdown mirrors; block ends and line breaks stay as line breaks.
     */
    public static function plain(?string $value, bool $paragraphs = false): string
    {
        $value = (string) $value;

        if ($value === '') {
            return '';
        }

        if (! self::looksLikeMarkup($value)) {
            return trim($value);
        }

        $spaced = $paragraphs ? (string) preg_replace('~</(p|h[1-6]|ul|ol|table|blockquote|pre|details)>~i', "\n\n", $value) : $value;
        $spaced = (string) preg_replace(['~<br\s*/?>~i', '~</(p|h[1-6]|li|tr|blockquote|pre|summary|details)>~i'], "\n", $spaced);

        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace(["/[ \t\u{00A0}]+/u", "/ *\n */", "/\n{3,}/"], [' ', "\n", "\n\n"], $text);

        return trim($text);
    }

    /**
     * Like plain(), but a link stays a link: Markdown `[words](address)`, a path made absolute with the site address (the mirrors).
     */
    public static function markdown(?string $value, string $siteUrl, bool $paragraphs = false): string
    {
        $linked = (string) preg_replace_callback(
            '~<a\s[^>]*?href\s*=\s*"([^"]*)"[^>]*>(.*?)</a>~isu',
            static function (array $match) use ($siteUrl): string {
                $words = trim((string) preg_replace('/\s+/u', ' ', strip_tags($match[2])));
                $address = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if ($words === '' || $address === '') {
                    return $words;
                }

                $address = str_starts_with($address, '/') ? rtrim($siteUrl, '/').$address : $address;

                return '[%'.str_replace(['[', ']'], '', $words).'%]('.str_replace([' ', ')'], ['%20', '%29'], $address).')';
            },
            (string) $value,
        );

        // An ordered list keeps its numbers (1. 2. 3.); every other item becomes a dash.
        $numbered = (string) preg_replace_callback('~<ol[^>]*>(.*?)</ol>~isu', static function (array $match): string {
            $number = 0;

            return '<ol>'.preg_replace_callback('~<li[^>]*>~i', static function () use (&$number): string {
                $number++;

                return $number.'. ';
            }, $match[1]).'</ol>';
        }, $linked);
        $structured = (string) preg_replace(['~<p>\s*<strong>([^<]{1,120})</strong>\s*</p>~iu', '~<li[^>]*>~i'], ["<h3>$1</h3>\n\n### $1\n\n", '- '], $numbered);
        $structured = (string) preg_replace('~<h3>[^<]*</h3>\n\n~u', '', $structured);

        return str_replace(['[%', '%]('], ['[', ']('], self::plain($structured, $paragraphs));
    }

    /**
     * The editor-ready form of a stored value (plain legacy text becomes paragraphs).
     */
    public static function forEditor(?string $value): ?string
    {
        $clean = self::clean($value);

        return $clean === '' ? null : $clean;
    }

    public static function isMarkup(string $value): bool
    {
        return self::looksLikeMarkup($value);
    }

    private static function looksLikeMarkup(string $value): bool
    {
        return preg_match('~<(?:/?(?:'.implode('|', [...self::ELEMENTS, ...self::UNWRAPPED]).'|h1|h5|h6|script|style|img|iframe)\b|!--)~i', $value) === 1;
    }

    private static function paragraphs(string $text): string
    {
        $paragraphs = preg_split('/\R{2,}/u', trim($text)) ?: [];

        return implode('', array_map(static fn (string $paragraph): string => '<p>'.nl2br(e(trim($paragraph)), false).'</p>', $paragraphs));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer instanceof HtmlSanitizer) {
            return self::$sanitizer;
        }

        $config = new HtmlSanitizerConfig;

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element);
        }

        foreach (self::UNWRAPPED as $element) {
            $config = $config->blockElement($element);
        }

        $config = $config
            ->allowAttribute('href', 'a')
            ->allowAttribute('colspan', ['th', 'td'])
            ->allowAttribute('rowspan', ['th', 'td'])
            ->allowAttribute('scope', ['th', 'td'])
            ->allowLinkSchemes(self::LINK_SCHEMES)
            ->allowRelativeLinks()
            ->withMaxInputLength(1_000_000);

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
