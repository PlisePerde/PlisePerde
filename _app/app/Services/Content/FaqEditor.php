<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\FaqException;
use App\Models\Faq;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * Saves a frequently asked question with its per-language texts in one transaction. A language needs both its question and its
 * answer or neither: a tab with neither is removed, so no half of a pair is ever shown or written into the FAQPage markup (ICR-19).
 */
final readonly class FaqEditor
{
    public function __construct(private Locales $locales, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  is_active, sort_order and translations[locale] = question, answer, is_ready
     *
     * @throws FaqException
     */
    public function save(?Faq $faq, array $data, User $actor): Faq
    {
        $kept = [];
        $emptied = [];

        foreach ($this->locales->codes() as $locale) {
            $row = (array) (((array) ($data['translations'] ?? []))[$locale] ?? []);
            $question = $this->text($row['question'] ?? null);
            $answer = RichText::store(is_string($row['answer'] ?? null) ? $row['answer'] : null);

            if ($question === null && $answer === null) {
                $emptied[] = $locale;

                continue;
            }

            if ($question === null) {
                throw FaqException::questionRequired($locale);
            }

            if ($answer === null) {
                throw FaqException::answerRequired($locale);
            }

            $kept[$locale] = ['question' => $question, 'answer' => $answer, 'is_ready' => (bool) ($row['is_ready'] ?? false)];
        }

        $saved = DB::transaction(function () use ($faq, $data, $kept, $emptied): Faq {
            $values = ['is_active' => (bool) ($data['is_active'] ?? true), 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0))];
            $faq instanceof Faq ? $faq->update($values) : $faq = Faq::query()->create($values);

            foreach ($kept as $locale => $row) {
                $faq->setTranslation($locale, $row);
            }

            foreach ($emptied as $locale) {
                $faq->removeTranslation($locale);
            }

            return $faq;
        });

        // The words stay out of the audit trail; the languages they were written in do not.
        $this->audit->record('content', 'faq_saved', 'Faq saved', ['faq' => $saved->public_id, 'active' => $saved->is_active, 'languages' => array_keys($kept)], $saved, $actor);

        return $saved;
    }

    private function text(mixed $value): ?string
    {
        $text = is_string($value) ? trim(strip_tags($value)) : '';

        return $text === '' ? null : $text;
    }
}
