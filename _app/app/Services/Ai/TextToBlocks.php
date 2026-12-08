<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiContentType;

/**
 * Turns plain generated text into the page block shape (SCN-02): blank-line separated paragraphs, `## ` lines as headings, and for
 * an FAQ every paragraph as question (first line) and answer (the rest). The block validator turns the plain paragraphs into cleaned rich text on save.
 */
final class TextToBlocks
{
    /**
     * @return list<array<string, mixed>>
     */
    public function convert(string $text, AiContentType $type): array
    {
        $parts = preg_split('/\R{2,}/', trim($text)) ?: [];

        if ($type === AiContentType::Faq) {
            $items = [];

            foreach ($parts as $part) {
                $lines = preg_split('/\R/', trim($part), 2) ?: [];

                if (count($lines) === 2 && trim($lines[1]) !== '') {
                    $items[] = ['question' => trim($lines[0]), 'answer' => trim($lines[1])];
                }
            }

            return $items === [] ? [] : [['type' => 'faq', 'items' => $items]];
        }

        $blocks = [];

        foreach ($parts as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            $blocks[] = str_starts_with($part, '## ')
                ? ['type' => 'heading', 'level' => 2, 'text' => trim(substr($part, 3))]
                : ['type' => 'paragraph', 'text' => $part];
        }

        return $blocks;
    }
}
