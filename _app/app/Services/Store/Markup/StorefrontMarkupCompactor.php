<?php

declare(strict_types=1);

namespace App\Services\Store\Markup;

/**
 * Makes a storefront page lighter without changing what is drawn (ADR-0824, ONB-23). One pass over the finished HTML does two things:
 *
 * - An icon drawing that the page repeats (the same paths inside the same kind of `<svg>`) is written once in a hidden sprite at the
 *   end of the body; every copy keeps its own `<svg>` with all its attributes and draws the shared paths through `<use>`. The outer
 *   `<svg>` keeps fill, stroke and size, so inherited painting and every class on it work as before.
 * - Runs of white space between and inside text are shortened: to one space, or to their line breaks alone. Browsers draw such a run
 *   the same way (as one space, or under `white-space: pre-line` as its line breaks); `pre`, `textarea`, `script` and `style` keep theirs.
 *
 * Kept as they are: drawings with anything but plain shapes and their geometry (a class, an id, a title, an Alpine binding), drawings
 * inside a persisted region (`x-persist`: that markup outlives the page whose sprite it would point at), and every attribute and tag.
 */
final class StorefrontMarkupCompactor
{
    private const array RAW_TEXT_ELEMENTS = ['script', 'style', 'pre', 'textarea'];

    private const array SHAPE_ELEMENTS = ['path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'g'];

    private const array SHAPE_ATTRIBUTES = [
        'd', 'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
        'stroke-miterlimit', 'stroke-opacity', 'opacity', 'transform', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry',
        'width', 'height', 'points', 'vector-effect',
    ];

    /** The bytes a shared copy adds: `<use href="#">` around the id, and `<g id="">` plus `</g>` in the sprite. */
    private const int USE_OVERHEAD = 17;

    private const int SPRITE_OVERHEAD = 14;

    private const string TAG_PATTERN = '/\G<(\/?)([a-zA-Z][a-zA-Z0-9:-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/';

    private const string PLACEHOLDER = "\x00svg:%d\x00";

    /** @var list<array{open: string, inner: string, raw: string}> */
    private array $drawings = [];

    public function compact(string $html): string
    {
        $bodyEnd = strripos($html, '</body>');

        if ($bodyEnd === false) {
            return $html;
        }

        $this->drawings = [];
        $output = $this->scan($html);

        return $this->placeDrawings($output);
    }

    private function scan(string $html): string
    {
        $length = strlen($html);
        $position = 0;
        $output = '';
        $persistDepth = 0;

        while ($position < $length) {
            $tagStart = strpos($html, '<', $position);

            if ($tagStart === false) {
                $output .= $this->collapseText(substr($html, $position));

                break;
            }

            $output .= $this->collapseText(substr($html, $position, $tagStart - $position));

            if (substr_compare($html, '<!--', $tagStart, 4) === 0) {
                $commentEnd = strpos($html, '-->', $tagStart + 4);
                $position = $commentEnd === false ? $length : $commentEnd + 3;
                $output .= substr($html, $tagStart, $position - $tagStart);

                continue;
            }

            if (preg_match(self::TAG_PATTERN, $html, $match, 0, $tagStart) !== 1) {
                $output .= '<';
                $position = $tagStart + 1;

                continue;
            }

            $tag = $match[0];
            $closing = $match[1] === '/';
            $name = strtolower($match[2]);
            $selfClosing = str_ends_with(rtrim($match[3]), '/');
            $afterTag = $tagStart + strlen($tag);

            if ($persistDepth > 0 && $name === 'div' && ! $selfClosing) {
                $persistDepth += $closing ? -1 : 1;
            } elseif (! $closing && $name === 'div' && preg_match('/\sx-persist\s*=/', $match[3]) === 1) {
                $persistDepth = 1;
            }

            if (! $closing && ! $selfClosing && in_array($name, self::RAW_TEXT_ELEMENTS, true)) {
                $end = $this->closingTagEnd($html, $name, $afterTag);
                $output .= substr($html, $tagStart, $end - $tagStart);
                $position = $end;

                continue;
            }

            if (! $closing && ! $selfClosing && $name === 'svg') {
                $end = $this->closingTagEnd($html, 'svg', $afterTag);
                $raw = substr($html, $tagStart, $end - $tagStart);
                $inner = substr($html, $afterTag, max(0, $end - $afterTag - 6));
                $output .= $persistDepth === 0 && $this->isPlainDrawing($inner) ? $this->remember($tag, trim($inner), $raw) : $raw;
                $position = $end;

                continue;
            }

            $output .= $tag;
            $position = $afterTag;
        }

        return $output;
    }

    /** The offset just after `</name>`, or the end of the text when the element is never closed. */
    private function closingTagEnd(string $html, string $name, int $from): int
    {
        $closing = stripos($html, '</'.$name, $from);

        if ($closing === false) {
            return strlen($html);
        }

        $end = strpos($html, '>', $closing);

        return $end === false ? strlen($html) : $end + 1;
    }

    /** Whether a drawing holds plain shapes only, so a copy of it draws the same wherever it is used. */
    private function isPlainDrawing(string $inner): bool
    {
        if (str_contains($inner, '<svg') || trim($inner) === '') {
            return false;
        }

        $rest = preg_replace_callback('/<\/?([a-zA-Z]+)((?:\s+[a-zA-Z:-]+="[^"<>]*")*)\s*\/?>/', function (array $element): string {
            if (! in_array($element[1], self::SHAPE_ELEMENTS, true)) {
                return '<';
            }

            preg_match_all('/\s+([a-zA-Z:-]+)="/', $element[2], $names);

            return array_diff($names[1], self::SHAPE_ATTRIBUTES) === [] ? '' : '<';
        }, $inner);

        return $rest !== null && trim($rest) === '';
    }

    private function remember(string $open, string $inner, string $raw): string
    {
        $this->drawings[] = ['open' => $open, 'inner' => $inner, 'raw' => $raw];

        return sprintf(self::PLACEHOLDER, count($this->drawings) - 1);
    }

    /** Puts every drawing back: repeated ones point at the sprite (when that saves bytes), the rest stay as they were written. */
    private function placeDrawings(string $output): string
    {
        $counts = array_count_values(array_column($this->drawings, 'inner'));
        $ids = [];

        foreach ($counts as $inner => $count) {
            if (($count - 1) * strlen((string) $inner) > $count * (self::USE_OVERHEAD + 9) + self::SPRITE_OVERHEAD + 9) {
                $ids[(string) $inner] = $this->idFor((string) $inner, $output, $ids);
            }
        }

        $replacements = [];

        foreach ($this->drawings as $index => $drawing) {
            $id = $ids[$drawing['inner']] ?? null;
            $replacements[sprintf(self::PLACEHOLDER, $index)] = $id === null ? $drawing['raw'] : $drawing['open'].'<use href="#'.$id.'"/></svg>';
        }

        $output = strtr($output, $replacements);

        if ($ids === []) {
            return $output;
        }

        $sprite = '<svg hidden aria-hidden="true"><defs>';

        foreach ($ids as $inner => $id) {
            $sprite .= '<g id="'.$id.'">'.$inner.'</g>';
        }

        $sprite .= '</defs></svg>';
        $bodyEnd = (int) strripos($output, '</body>');

        return substr($output, 0, $bodyEnd).$sprite.substr($output, $bodyEnd);
    }

    /**
     * An id made from the drawing itself, so the same drawing has the same id on every page; longer when the short one is taken.
     *
     * @param  array<string, string>  $taken
     */
    private function idFor(string $inner, string $document, array $taken): string
    {
        $hash = hash('xxh3', $inner);

        foreach ([8, 12, 16] as $length) {
            $id = 'i'.substr($hash, 0, $length);

            if (! in_array($id, $taken, true) && ! str_contains($document, 'id="'.$id.'"')) {
                return $id;
            }
        }

        return 'i'.$hash.count($taken);
    }

    /**
     * Shortens every run of two or more white-space characters: a run without a line break becomes one space, a run with line breaks
     * keeps its line breaks and loses the spaces and tabs around them. A text shown with `white-space: pre-line` (an offer's terms, a
     * fabric fact) therefore keeps its empty lines, and ordinary text is drawn as before.
     */
    private function collapseText(string $text): string
    {
        if ($text === '' || strpbrk($text, " \t\n\r\f") === false) {
            return $text;
        }

        return (string) preg_replace_callback('/[ \t\n\r\f]{2,}/', static function (array $run): string {
            $lineBreaks = preg_match_all('/\r\n|\r|\n/', $run[0]);

            return $lineBreaks > 0 ? str_repeat("\n", (int) $lineBreaks) : ' ';
        }, $text);
    }
}
