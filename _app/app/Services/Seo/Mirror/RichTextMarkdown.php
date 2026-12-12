<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Services\Content\RichText;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\Str;

/**
 * Editor-written rich text as Markdown for the mirrors: headings, paragraphs, lists, tables, quotes, emphasis and links keep their
 * shape (a plain-text strip would run a table into one line). The input is cleaned to the RichText allow-list first, so only
 * those elements are met.
 */
final class RichTextMarkdown
{
    private const array HEADINGS = ['h2' => '##', 'h3' => '###', 'h4' => '####'];

    public function convert(?string $html, string $siteUrl): string
    {
        $clean = RichText::clean($html);

        if ($clean === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$clean.'</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);

        return $body instanceof DOMNode ? trim($this->blocks($body, $siteUrl)) : '';
    }

    private function blocks(DOMNode $parent, string $siteUrl): string
    {
        $out = '';

        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $text = $this->squash($node->textContent);
                $out .= $text === '' ? '' : $text."\n\n";

                continue;
            }

            if (! $node instanceof DOMElement) {
                continue;
            }

            $out .= $this->block($node, $siteUrl);
        }

        return $out;
    }

    private function block(DOMElement $element, string $siteUrl): string
    {
        $name = $this->tag($element);

        return match (true) {
            isset(self::HEADINGS[$name]) => self::HEADINGS[$name].' '.$this->inline($element, $siteUrl)."\n\n",
            $name === 'ul', $name === 'ol' => $this->list($element, $siteUrl, 0)."\n",
            $name === 'table' => $this->table($element, $siteUrl),
            $name === 'blockquote' => $this->quote($element, $siteUrl),
            $name === 'hr' => "---\n\n",
            $name === 'details' => $this->blocks($element, $siteUrl),
            $name === 'summary' => '**'.$this->inline($element, $siteUrl)."**\n\n",
            default => ($text = $this->inline($element, $siteUrl)) === '' ? '' : $text."\n\n",
        };
    }

    private function list(DOMElement $list, string $siteUrl, int $depth): string
    {
        $ordered = $this->tag($list) === 'ol';
        $number = 0;
        $out = '';

        foreach ($list->childNodes as $item) {
            if (! $item instanceof DOMElement || $this->tag($item) !== 'li') {
                continue;
            }

            $number++;
            $marker = $ordered ? $number.'.' : '-';
            $out .= str_repeat('  ', $depth).$marker.' '.$this->itemText($item, $siteUrl)."\n";

            foreach ($item->childNodes as $child) {
                if ($child instanceof DOMElement && in_array($this->tag($child), ['ul', 'ol'], true)) {
                    $out .= $this->list($child, $siteUrl, $depth + 1);
                }
            }
        }

        return $out;
    }

    /**
     * The words of a list item without its nested lists (those follow as indented lines).
     */
    private function itemText(DOMElement $item, string $siteUrl): string
    {
        $parts = [];

        foreach ($item->childNodes as $child) {
            if ($child instanceof DOMElement && in_array($this->tag($child), ['ul', 'ol'], true)) {
                continue;
            }

            $parts[] = $this->inlineNode($child, $siteUrl);
        }

        return $this->squash(implode('', $parts));
    }

    private function table(DOMElement $table, string $siteUrl): string
    {
        $rows = [];

        foreach ($table->getElementsByTagName('tr') as $row) {
            $cells = [];

            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array($this->tag($cell), ['th', 'td'], true)) {
                    $cells[] = str_replace('|', '\\|', $this->inline($cell, $siteUrl));
                }
            }

            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        if ($rows === []) {
            return '';
        }

        $columns = max(array_map('count', $rows));
        $line = static fn (array $cells): string => '| '.implode(' | ', array_pad($cells, $columns, '')).' |';
        $out = [$line(array_shift($rows)), '|'.str_repeat(' --- |', $columns)];

        foreach ($rows as $cells) {
            $out[] = $line($cells);
        }

        return implode("\n", $out)."\n\n";
    }

    private function quote(DOMElement $quote, string $siteUrl): string
    {
        $lines = array_filter(array_map('trim', explode("\n", trim($this->blocks($quote, $siteUrl)))), static fn (string $line): bool => $line !== '');

        return implode("\n", array_map(static fn (string $line): string => '> '.$line, $lines))."\n\n";
    }

    private function inline(DOMNode $parent, string $siteUrl): string
    {
        $out = '';

        foreach ($parent->childNodes as $child) {
            $out .= $this->inlineNode($child, $siteUrl);
        }

        return $this->squash($out);
    }

    private function inlineNode(DOMNode $node, string $siteUrl): string
    {
        if ($node instanceof DOMText) {
            return $node->textContent;
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $inner = $this->inline($node, $siteUrl);

        return match ($this->tag($node)) {
            'strong', 'b' => $inner === '' ? '' : '**'.$inner.'**',
            'em', 'i' => $inner === '' ? '' : '*'.$inner.'*',
            'br' => ' ',
            'a' => $this->link($node, $inner, $siteUrl),
            default => $inner,
        };
    }

    private function link(DOMElement $anchor, string $words, string $siteUrl): string
    {
        $address = trim($anchor->getAttribute('href'));

        if ($words === '' || $address === '') {
            return $words;
        }

        $address = str_starts_with($address, '/') ? rtrim($siteUrl, '/').$address : $address;

        return '['.str_replace(['[', ']'], '', $words).']('.str_replace([' ', ')'], ['%20', '%29'], $address).')';
    }

    private function squash(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * The lower-case name of an HTML element: an ASCII identifier, never Turkish text.
     */
    private function tag(DOMElement $element): string
    {
        return Str::lower($element->tagName);
    }
}
