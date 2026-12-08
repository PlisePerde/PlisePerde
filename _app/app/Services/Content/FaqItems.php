<?php

declare(strict_types=1);

namespace App\Services\Content;

use Illuminate\Support\Facades\DB;

/**
 * The questions the FAQ page shows in one language (ICR-19): the active ones that are marked ready in it, in the order staff set.
 * The page, its FAQPage markup and its Markdown mirror all read them from here, so the three always agree.
 */
final class FaqItems
{
    /** The page kind that shows the questions (PageEditor::KINDS). */
    public const string PAGE_KIND = 'faq';

    /**
     * @return list<array{question: string, answer: string}>
     */
    public function in(string $locale): array
    {
        $rows = DB::table('faqs as f')->join('faq_translations as t', 't.faq_id', '=', 'f.id')
            ->where('f.is_active', true)->where('t.locale', $locale)->where('t.is_ready', true)
            ->orderBy('f.sort_order')->orderBy('f.id')
            ->get(['t.question', 't.answer']);

        return array_values($rows->map(static fn (object $row): array => ['question' => (string) $row->question, 'answer' => (string) $row->answer])->all());
    }

    /**
     * Only the page of kind "faq" carries them.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function forPage(string $pageKind, string $locale): array
    {
        return $pageKind === self::PAGE_KIND ? $this->in($locale) : [];
    }
}
