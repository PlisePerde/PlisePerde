<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Data\Ai\AiFacts;
use App\Services\Localization\TurkishText;

/**
 * Notes shown beside a generated text before it can be approved: duration claims the catalog facts do not carry (translation.md
 * section 10.2) and, for Turkish, the mechanical points of the writing checklist (turkish-writing.md TRK-29). They never
 * replace the human review.
 */
final readonly class ContentWritingCheck
{
    public const string DURATION = 'duration';

    public const string WRITING = 'writing';

    private const string DURATION_PATTERN = '/(?<![\d.,])\d+(?:[.,]\d+)?\s?(?:yıl|ay|hafta|gün|iş günü|saat|years?|months?|weeks?|days?|business days?|hours?|jahre?n?|monate?n?|wochen?|tage?n?|stunden?|ans?|mois|semaines?|jours?|heures?|jaar|maanden?|weken?|week|dagen|dag|uur)(?![\p{L}])/iu';

    public function __construct(private TurkishText $text) {}

    /**
     * @return list<array{kind: string, found: string}>
     */
    public function notes(string $text, string $locale, ?AiFacts $facts): array
    {
        $notes = [];
        $known = $this->text->lower(implode("\n", $facts->lines ?? []), $locale);

        if (preg_match_all(self::DURATION_PATTERN, $text, $durations) > 0) {
            foreach ($durations[0] as $claim) {
                if (! str_contains($known, $this->text->lower($claim, $locale))) {
                    $notes[] = ['kind' => self::DURATION, 'found' => $claim];
                }
            }
        }

        return $locale === 'tr' ? [...$notes, ...$this->turkish($text)] : $notes;
    }

    /**
     * @return list<array{kind: string, found: string}>
     */
    private function turkish(string $text): array
    {
        $lowered = $this->text->lower($text);
        $notes = [];

        foreach (config()->array('ai.turkish_writing_patterns') as $pattern) {
            if (preg_match_all((string) $pattern, $lowered, $matches) > 0) {
                foreach (array_unique($matches[0]) as $found) {
                    $notes[] = ['kind' => self::WRITING, 'found' => $found];
                }
            }
        }

        foreach (config()->array('ai.turkish_writing_case_patterns') as $pattern) {
            if (preg_match_all((string) $pattern, $text, $matches) > 0) {
                foreach (array_unique($matches[0]) as $found) {
                    $notes[] = ['kind' => self::WRITING, 'found' => trim($found)];
                }
            }
        }

        return $notes;
    }
}
