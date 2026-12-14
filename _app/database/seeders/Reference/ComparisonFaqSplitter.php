<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Services\Content\RichText;

/**
 * The questions of a comparison page belong in the FAQ list of its SEO panel (`seo.{locale}.faq`), which the page draws under its text and
 * writes into the FAQPage markup. This takes the FAQ block, and the heading that stood over it, out of the content blocks and hands back
 * the questions as the plain pairs that list stores.
 */
final class ComparisonFaqSplitter
{
    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return array{blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}
     */
    public function split(array $blocks): array
    {
        $faq = [];
        $kept = [];

        foreach ($blocks as $index => $block) {
            if (($block['type'] ?? null) === 'faq') {
                foreach ((array) ($block['items'] ?? []) as $item) {
                    $question = RichText::plain((string) ($item['question'] ?? ''));
                    $answer = RichText::plain((string) ($item['answer'] ?? ''), true);

                    if ($question !== '' && $answer !== '') {
                        $faq[] = ['question' => $question, 'answer' => $answer];
                    }
                }

                if (($kept[array_key_last($kept)]['type'] ?? null) === 'heading') {
                    array_pop($kept);
                }

                continue;
            }

            $kept[] = $block;
        }

        return ['blocks' => $kept, 'faq' => $faq];
    }
}
