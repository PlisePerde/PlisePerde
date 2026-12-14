<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * Checks a text against the owner's writing rules (docs/01-rules/content-writing.md, CNT-00..31). The lists and numbers come from
 * `config/content_rules.php`. The class needs nothing from the application, so the editor hook runs it on its own.
 *
 * Modes: `phrases` checks only the banned wording (every text, every file); `label` adds the sentence length; `article` checks the whole
 * list of rules that can be counted. What cannot be counted (a human voice, originality, evidence) stays with the writer.
 */
final class WritingRules
{
    public const string PHRASES = 'phrases';

    public const string LABEL = 'label';

    public const string ARTICLE = 'article';

    /**
     * @param  array<string, mixed>  $rules
     */
    public function __construct(private readonly array $rules) {}

    /**
     * @return list<array{rule: string, message: string}>
     */
    public function check(string $text, string $mode = self::ARTICLE, string $subject = ''): array
    {
        $found = $this->banned($text);

        if ($mode === self::PHRASES) {
            return $found;
        }

        $plain = $this->plain($text);
        $found = [...$found, ...$this->longSentences($this->plain($this->sentenceSource($text)))];

        return $mode === self::LABEL ? $found : [...$found, ...$this->article($text, $plain, $subject)];
    }

    /**
     * @return list<array{rule: string, message: string}>
     */
    private function banned(string $text): array
    {
        $lowered = $this->lower($this->plain($text));
        $found = [];
        $lists = ['CNT-10' => (array) $this->rules['banned_patterns'], 'CNT-11' => (array) $this->rules['banned_words'], 'CNT-07' => (array) $this->rules['banned_voice']];

        foreach ($lists as $rule => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($this->lower((string) $pattern), '/').'/u', $lowered) === 1) {
                    $found[] = ['rule' => $rule, 'message' => 'banned wording: "'.$pattern.'"'];
                }
            }
        }

        return $found;
    }

    /**
     * Tables are rows of cells, not sentences; a list item and a heading each end where their tag ends.
     */
    private function sentenceSource(string $html): string
    {
        $html = (string) preg_replace('/<table[\s>].*?<\/table>/isu', ' ', $html);

        return (string) preg_replace('/<\/(li|h[1-6])>/i', '. ', $html);
    }

    /**
     * @return list<array{rule: string, message: string}>
     */
    private function longSentences(string $plain): array
    {
        $found = [];
        $max = (int) $this->rules['sentence_words_max'];

        foreach ($this->sentences($plain) as $sentence) {
            $words = $this->words($sentence);

            if ($words > $max) {
                $found[] = ['rule' => 'CNT-05', 'message' => $words.' words in one sentence (maximum '.$max.'): "'.mb_substr($sentence, 0, 70).'…"'];
            }
        }

        return $found;
    }

    /**
     * @return list<array{rule: string, message: string}>
     */
    private function article(string $html, string $plain, string $subject): array
    {
        $found = [];
        $paragraphs = $this->paragraphs($html);
        $limits = (array) $this->rules['paragraph_words'];

        foreach ($paragraphs as $index => $paragraph) {
            $words = $this->words($paragraph);

            if ($words < (int) $limits['min'] || $words > (int) $limits['max']) {
                $found[] = ['rule' => 'CNT-03', 'message' => 'paragraph '.($index + 1).' has '.$words.' words (allowed '.$limits['min'].'–'.$limits['max'].'): "'.mb_substr($paragraph, 0, 50).'…"'];
            }
        }

        $found = [...$found, ...$this->conjunctions($plain), ...$this->paragraphConjunctions($paragraphs), ...$this->repeats(implode(' ', $paragraphs), $subject), ...$this->openings($paragraphs)];
        $total = $this->words($plain);

        foreach ((array) $this->rules['emphasis'] as $tag => $range) {
            $count = $this->emphasised($html, (string) $tag);
            $scale = min(1.0, $total / (int) $this->rules['scale_words']);
            $least = (int) ceil((int) $range['min'] * $scale);

            if ($count < $least || $count > (int) $range['max']) {
                $found[] = ['rule' => 'CNT-23', 'message' => '<'.$tag.'> covers '.$count.' words (allowed '.$least.'–'.$range['max'].' for '.$total.' words)'];
            }
        }

        if ($total >= (int) $this->rules['structure_from_words']) {
            foreach (['ul' => 'bulleted list', 'ol' => 'numbered list', 'table' => 'table'] as $tag => $name) {
                if (preg_match('/<'.$tag.'[\s>]/i', $html) !== 1) {
                    $found[] = ['rule' => $tag === 'table' ? 'CNT-21' : 'CNT-22', 'message' => 'no '.$name.' in a text of '.$total.' words'];
                }
            }
        }

        return $found;
    }

    /**
     * @return list<array{rule: string, message: string}>
     */
    private function conjunctions(string $plain): array
    {
        $found = [];
        $lowered = $this->lower($plain);

        foreach ((array) $this->rules['conjunctions'] as $word) {
            $count = preg_match_all('/(?<![\p{L}\p{N}])'.preg_quote((string) $word, '/').'(?![\p{L}\p{N}])/u', $lowered);

            if ($count > (int) $this->rules['conjunction_max']) {
                $found[] = ['rule' => 'CNT-09', 'message' => '"'.$word.'" appears '.$count.' times (at most '.$this->rules['conjunction_max'].')'];
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $paragraphs
     * @return list<array{rule: string, message: string}>
     */
    private function paragraphConjunctions(array $paragraphs): array
    {
        $found = [];

        foreach ($paragraphs as $index => $paragraph) {
            foreach ((array) $this->rules['conjunctions_per_paragraph'] as $word) {
                $count = preg_match_all('/(?<![\p{L}\p{N}])'.preg_quote((string) $word, '/').'(?![\p{L}\p{N}])/u', $this->lower($paragraph));

                if ($count > (int) $this->rules['conjunction_max']) {
                    $found[] = ['rule' => 'CNT-09', 'message' => '"'.$word.'" appears '.$count.' times in paragraph '.($index + 1).' (at most '.$this->rules['conjunction_max'].')'];
                }
            }
        }

        return $found;
    }

    /**
     * A word (its first five letters stand for its endings) that comes back more often than the owner allows. The title words of the page
     * are its subject and are left out.
     *
     * @return list<array{rule: string, message: string}>
     */
    private function repeats(string $plain, string $subject): array
    {
        $stop = array_flip(array_map($this->lower(...), (array) $this->rules['stopwords']));
        $subjectKeys = array_flip(array_map($this->key(...), $this->tokens($subject)));
        $counts = [];

        foreach ($this->tokens($plain) as $word) {
            if (mb_strlen($word) < (int) $this->rules['word_repeat_min_length'] || isset($stop[$word]) || isset($subjectKeys[$this->key($word)])) {
                continue;
            }

            $counts[$this->key($word)][] = $word;
        }

        $found = [];

        foreach ($counts as $words) {
            if (count($words) > (int) $this->rules['word_repeat_max']) {
                $found[] = ['rule' => 'CNT-17', 'message' => '"'.$words[0].'" comes back '.count($words).' times (at most '.$this->rules['word_repeat_max'].')'];
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private function tokens(string $text): array
    {
        preg_match_all('/[\p{L}]+/u', $this->lower($text), $matches);

        return $matches[0];
    }

    private function key(string $word): string
    {
        return mb_strlen($word) >= 7 ? mb_substr($word, 0, 5) : $word;
    }

    /**
     * @param  list<string>  $paragraphs
     * @return list<array{rule: string, message: string}>
     */
    private function openings(array $paragraphs): array
    {
        $seen = [];
        $found = [];

        foreach ($paragraphs as $index => $paragraph) {
            $opening = $this->lower(implode(' ', array_slice(preg_split('/\s+/u', trim($paragraph)) ?: [], 0, 2)));

            if (isset($seen[$opening])) {
                $found[] = ['rule' => 'CNT-06', 'message' => 'paragraphs '.($seen[$opening] + 1).' and '.($index + 1).' open with the same words: "'.$opening.'"'];
            }

            $seen[$opening] ??= $index;
        }

        return $found;
    }

    /**
     * Words that sit inside the emphasis tag; a nested heading, list or table does not count as a paragraph.
     */
    private function emphasised(string $html, string $tag): int
    {
        preg_match_all('/<'.$tag.'(?:\s[^>]*)?>(.*?)<\/'.$tag.'>/isu', $html, $matches);

        return array_sum(array_map(fn (string $inner): int => $this->words($this->plain($inner)), $matches[1]));
    }

    /**
     * @return list<string>
     */
    private function paragraphs(string $html): array
    {
        $html = (string) preg_replace('/<(ul|ol|table)[\s>].*?<\/\1>/isu', ' ', $html);
        preg_match_all('/<p[\s>].*?<\/p>/isu', $html, $matches);

        $paragraphs = array_map(fn (string $paragraph): string => $this->plain($paragraph), $matches[0]);

        return array_values(array_filter($paragraphs, static fn (string $paragraph): bool => $paragraph !== ''));
    }

    /**
     * @return list<string>
     */
    private function sentences(string $plain): array
    {
        $parts = preg_split('/(?<=[.!?…])\s+(?=[\p{Lu}"\'“‘„«»‚(\d])/u', trim($plain)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $sentence): bool => $sentence !== ''));
    }

    private function words(string $text): int
    {
        return preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\'’.,%\/-]*/u', $text);
    }

    private function plain(string $text): string
    {
        $text = (string) preg_replace('/<(br|\/p|\/li|\/h[1-6]|\/tr|\/td|\/th)[^>]*>/i', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function lower(string $text): string
    {
        return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $text), 'UTF-8');
    }
}
