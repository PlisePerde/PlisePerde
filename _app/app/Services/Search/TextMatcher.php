<?php

declare(strict_types=1);

namespace App\Services\Search;

/**
 * Scores folded texts against folded search terms (the typed query first, then its synonyms): every required word of a term
 * must be found in some field; a whole word beats the start of a word, which beats a hit inside one, and the title weighs
 * more than keywords, summary and body (config `search.weights.fields`). Body texts are matched from the start of a word only.
 */
final readonly class TextMatcher
{
    private const int INSIDE_MIN_LENGTH = 3;

    public function __construct(private WordForms $forms) {}

    /**
     * The terms prepared once, so a long list of texts is not analysed again for every text.
     *
     * @param  list<string>  $terms  folded, the typed one first
     * @return list<array{phrase: string, penalty: int, words: list<list<string>>}>
     */
    public function plan(array $terms, string $locale): array
    {
        $step = (int) config()->array('search.weights')['synonym_penalty'];
        $plan = [];

        foreach ($terms as $position => $term) {
            $words = array_map(fn (string $word): array => $this->forms->of($word, $locale), $this->forms->required($term, $locale));

            if ($words !== []) {
                $plan[] = ['phrase' => $term, 'penalty' => $position * $step, 'words' => $words];
            }
        }

        return $plan;
    }

    /**
     * @param  list<array{phrase: string, penalty: int, words: list<list<string>>}>  $plan
     * @param  array{title: string, keywords: string, summary: string, body: string}  $fields  folded texts
     * @return int 0 when no term has every word in the texts
     */
    public function score(array $plan, array $fields): int
    {
        $weights = config()->array('search.weights');
        $padded = array_map(static fn (string $text): string => ' '.$text.' ', $fields);
        $best = 0;

        foreach ($plan as $term) {
            $total = 0;

            foreach ($term['words'] as $forms) {
                $points = $this->word($forms, $padded, (array) $weights['fields'], (int) $weights['stem_penalty']);

                if ($points === 0) {
                    continue 2;
                }

                $total += $points;
            }

            $total += match (true) {
                $fields['title'] === $term['phrase'] => (int) $weights['title_is_query'],
                str_starts_with($fields['title'], $term['phrase']) => (int) $weights['title_starts_with_query'],
                str_contains($padded['title'], ' '.$term['phrase']) => (int) $weights['title_holds_query'],
                default => 0,
            };

            $best = max($best, $total - $term['penalty'], 1);
        }

        return $best;
    }

    /**
     * @param  list<string>  $forms  the typed word first
     * @param  array<string, string>  $padded  field => text between spaces
     * @param  array<array-key, mixed>  $weights  field => kind => points
     */
    private function word(array $forms, array $padded, array $weights, int $stemPenalty): int
    {
        $best = 0;

        foreach ($forms as $index => $form) {
            foreach ($padded as $field => $text) {
                $points = (array) ($weights[$field] ?? []);
                $found = match (true) {
                    str_contains($text, ' '.$form.' ') => (int) $points['word'],
                    str_contains($text, ' '.$form) => (int) $points['start'],
                    strlen($form) >= self::INSIDE_MIN_LENGTH && str_contains($text, $form) => (int) $points['inside'],
                    default => 0,
                };

                if ($found > 0) {
                    $best = max($best, $found - ($index > 0 ? $stemPenalty : 0), 1);
                }
            }
        }

        return $best;
    }
}
