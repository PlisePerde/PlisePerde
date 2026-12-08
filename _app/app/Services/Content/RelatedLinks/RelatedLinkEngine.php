<?php

declare(strict_types=1);

namespace App\Services\Content\RelatedLinks;

use App\Services\Localization\Locales;
use App\Services\Seo\RelatedLinks as GeneralLinks;
use Illuminate\Support\Facades\DB;

/**
 * Chooses the pages that really belong to a page (ADR-0789): it reads the page's title, summary and text, weighs the words a
 * candidate's name stands on by how rare they are among the candidates (so "plise" or "perde" alone never links anything), and
 * returns none, one, two or three candidates - never padded. Scores run 0-100.
 */
final readonly class RelatedLinkEngine
{
    public function __construct(
        private RelatedLinkCandidates $candidates,
        private RelatedLinkSource $sources,
        private RelatedLinkText $text,
        private GeneralLinks $general,
    ) {}

    /**
     * @return list<array{type: string, id: int, score: int}> best first
     */
    public function choose(string $type, int $id, string $locale): array
    {
        $source = $this->sources->read($type, $id, $locale);

        if ($source === null) {
            return [];
        }

        $scored = $this->score($type, $id, $locale, $source);
        $default = app(Locales::class)->default()->code;

        // The same page exists in every language, but its words differ ("nasil olculur" / "hoe meet je"): a clear match found in the
        // default language is carried to a language where the target is live too, a little below its own score, so the language's own
        // matches still win ties.
        if ($locale !== $default) {
            $defaultSource = $this->sources->read($type, $id, $default);
            $carried = $defaultSource === null ? [] : $this->score($type, $id, $default, $defaultSource);
            $pool = [];

            foreach ($this->candidates->all($locale) as $candidate) {
                $pool[$candidate['type'].':'.$candidate['id']] = true;
            }

            $own = [];

            foreach ($scored as $item) {
                $own[$item['type'].':'.$item['id']] = true;
            }

            $penalty = config()->integer('internal_links.carried_penalty');

            foreach ($carried as $item) {
                $key = $item['type'].':'.$item['id'];

                if (isset($pool[$key]) && ! isset($own[$key])) {
                    $scored[] = ['type' => $item['type'], 'id' => $item['id'], 'group' => $item['group'], 'score' => max(0, $item['score'] - $penalty)];
                }
            }
        }

        return $this->select($scored, $source['group']);
    }

    /**
     * Every candidate with a topic match and its score, unselected.
     *
     * @param  array{title: string, summary: string, body: string, links: list<string>, group: string}  $source
     * @return list<array{type: string, id: int, group: string, score: int}>
     */
    private function score(string $type, int $id, string $locale, array $source): array
    {

        $pool = $this->candidates->all($locale);
        $weights = $this->weights($pool, $locale);
        $titleWords = $this->text->words($source['title'], $locale);
        $summaryWords = $this->text->words($source['summary'], $locale);
        $bodyWords = $this->text->words($source['body'], $locale);
        $present = [
            'title' => $this->presence($titleWords, $locale),
            'summary' => $this->presence($summaryWords, $locale),
            'body' => $this->presence($bodyWords, $locale),
        ];
        $known = $present['title']['stems'] + $present['summary']['stems'] + $present['body']['stems'];
        $titleStems = array_map(fn (string $word): string => $this->text->stem($word, $locale), $titleWords);
        $titlePhrase = $this->text->phrase($source['title'], $locale);
        $bodyPhrase = $this->text->phrase($source['summary'].' '.$source['body'], $locale);
        $skip = $this->skipped($type, $source, $locale);
        $related = $this->related($type, $id);
        $full = config()->float('internal_links.full_match_mass');
        $scored = [];

        foreach ($pool as $candidate) {
            if (($candidate['type'] === $type && $candidate['id'] === $id) || isset($skip[$candidate['absoluteUrl']]) || isset($skip[$candidate['url']])) {
                continue;
            }

            $nameWords = array_values(array_unique($this->text->words($candidate['name'], $locale)));

            if ($nameWords === []) {
                continue;
            }

            $total = 0.0;

            foreach ($nameWords as $word) {
                $total += $weights[$this->text->stem($word, $locale)] ?? 0.0;
            }

            $linked = isset($related[$candidate['type'].':'.$candidate['id']]);
            $title = $this->mass($nameWords, $present['title'], $weights, $locale, $total);
            $summary = $this->mass($nameWords, $present['summary'], $weights, $locale, $total);
            $body = $this->mass($nameWords, $present['body'], $weights, $locale, $total);
            $namePhrase = $this->text->phrase($candidate['name'], $locale);
            $reverse = $this->reverseMass($titleStems, $this->text->stems($candidate['name'].' '.$candidate['summary'], $locale), $weights);

            // A topic match needs real evidence: two weighty words, or one whole word that is weighty on its own and carries most of the name. A single shared
            // word stem ("calis" in "calisir" and "calisma") is not enough.
            $evidence = max($title['distinct'], $summary['distinct'], $body['distinct']) >= 2 || (max($title['exact'], $summary['exact'], $body['exact']) >= $full * config()->float('internal_links.evidence_exact_share') && max($title['share'], $summary['share'], $body['share']) >= 0.6);

            if (! $evidence && ! $linked) {
                continue;
            }

            $score = 38 * min(1.0, $title['mass'] / $full)
                + 14 * min(1.0, $summary['mass'] / $full)
                + 16 * min(1.0, $body['mass'] / $full)
                + 18 * min(1.0, $reverse / $full);

            if (count($nameWords) >= 2 && str_contains($titlePhrase, $namePhrase)) {
                $score += 14;
            }

            if (count($nameWords) >= 2 && str_contains($bodyPhrase, $namePhrase)) {
                $score += 8;
            }

            // A product and the category it is listed in belong together whatever the words say.
            if ($linked) {
                $score += (float) $related[$candidate['type'].':'.$candidate['id']];
            }

            // Affinity only supports a topic match; it never creates one.
            if ($score >= 12) {
                $score += (float) config()->integer('internal_links.affinity.'.$source['group'].'.'.$candidate['group'], 0);
            }

            if ($score < 1.0 || ($known === [] && ! $linked)) {
                continue;
            }

            $scored[] = ['type' => $candidate['type'], 'id' => $candidate['id'], 'group' => $candidate['group'], 'score' => (int) round(min(100.0, $score))];
        }

        return $scored;
    }

    /**
     * @param  list<array{type: string, id: int, group: string, score: int}>  $scored
     * @param  string  $group  the source's group: some groups have a lower bar (`internal_links.min_score_by_group`)
     * @return list<array{type: string, id: int, score: int}>
     */
    private function select(array $scored, string $group): array
    {
        usort($scored, static fn (array $a, array $b): int => [$b['score'], $a['id']] <=> [$a['score'], $b['id']]);
        $min = config()->integer('internal_links.min_score_by_group.'.$group, config()->integer('internal_links.min_score'));
        $floor = ($scored[0]['score'] ?? 0) * config()->float('internal_links.relative_floor');
        $cap = config()->integer('internal_links.per_type_cap');
        $picked = [];
        $perType = [];

        foreach ($scored as $item) {
            if ($item['score'] < $min || $item['score'] < $floor || count($picked) >= config()->integer('internal_links.max') || ($perType[$item['type']] ?? 0) >= $cap) {
                continue;
            }

            $perType[$item['type']] = ($perType[$item['type']] ?? 0) + 1;
            $picked[] = ['type' => $item['type'], 'id' => $item['id'], 'score' => $item['score']];
        }

        return $picked;
    }

    /**
     * Inverse document frequency of every stem over the names of the pool: a stem in every name weighs nothing.
     *
     * @param  list<array{type: string, id: int, group: string, name: string, summary: string, slug: string, url: string, absoluteUrl: string}>  $pool
     * @return array<string, float>
     */
    private function weights(array $pool, string $locale): array
    {
        $frequency = [];

        foreach ($pool as $candidate) {
            foreach (array_unique($this->text->stems($candidate['name'], $locale)) as $stem) {
                $frequency[$stem] = ($frequency[$stem] ?? 0) + 1;
            }
        }

        $total = max(1, count($pool));

        return array_map(static fn (int $count): float => max(0.0, log($total / $count)), $frequency);
    }

    /**
     * The words of a text, whole and as stems, with how often each stem occurs.
     *
     * @param  list<string>  $words
     * @return array{words: array<string, true>, stems: array<string, int>}
     */
    private function presence(array $words, string $locale): array
    {
        $stems = [];

        foreach ($words as $word) {
            $stem = $this->text->stem($word, $locale);
            $stems[$stem] = ($stems[$stem] ?? 0) + 1;
        }

        return ['words' => array_fill_keys($words, true), 'stems' => $stems];
    }

    /**
     * How much of a candidate's name a text covers: whole words count fully, a shared stem half. `mass` is the weight covered,
     * scaled by the share of the name's weight that the text covers.
     *
     * @param  list<string>  $nameWords
     * @param  array{words: array<string, true>, stems: array<string, int>}  $text
     * @param  array<string, float>  $weights
     * @return array{mass: float, distinct: int, exact: float, share: float}
     */
    private function mass(array $nameWords, array $text, array $weights, string $locale, float $total): array
    {
        $mass = 0.0;
        $exact = 0.0;
        $distinct = 0;

        foreach ($nameWords as $word) {
            $stem = $this->text->stem($word, $locale);
            $weight = $weights[$stem] ?? 0.0;

            if (isset($text['words'][$word])) {
                $mass += $weight;
                $exact = max($exact, $weight);
            } elseif (isset($text['stems'][$stem])) {
                $mass += $weight * config()->float('internal_links.stem_match_weight');
            } else {
                continue;
            }

            if ($weight > 0.3) {
                $distinct++;
            }
        }

        $share = $total > 0.0 ? min(1.0, $mass / $total) : 0.0;

        return ['mass' => $mass * (0.4 + 0.6 * $share), 'distinct' => $distinct, 'exact' => $exact, 'share' => $share];
    }

    /**
     * Pages tied to the source by data, not by words: the categories a product is listed in (its primary one counts most). The
     * other way round is not linked: which two of a category's dozen products to show would be arbitrary.
     *
     * @return array<string, int> "type:id" => points
     */
    private function related(string $type, int $id): array
    {
        if ($type === 'product') {
            return DB::table('category_product')->where('product_id', $id)->get(['category_id', 'is_primary'])->mapWithKeys(static fn (object $row): array => ['category:'.$row->category_id => $row->is_primary ? 50 : 42])->all();
        }

        return [];
    }

    /**
     * How much of the source title's weighty words the candidate itself talks about (name and summary).
     *
     * @param  list<string>  $titleStems
     * @param  list<string>  $candidateStems
     * @param  array<string, float>  $weights
     */
    private function reverseMass(array $titleStems, array $candidateStems, array $weights): float
    {
        $present = array_flip($candidateStems);
        $mass = 0.0;

        foreach (array_unique($titleStems) as $stem) {
            if (isset($present[$stem])) {
                $mass += $weights[$stem] ?? 0.0;
            }
        }

        return $mass;
    }

    /**
     * Addresses the page already links (in its text, and in the general sections of CRW-24), as keys.
     *
     * @param  array{title: string, summary: string, body: string, links: list<string>, group: string}  $source
     * @return array<string, true>
     */
    private function skipped(string $type, array $source, string $locale): array
    {
        $skip = [];

        foreach ($source['links'] as $link) {
            $path = (string) parse_url($link, PHP_URL_PATH);
            $skip[$link] = true;
            $skip['/'.trim($path, '/').'/'] = true;
        }

        $general = match ($type) {
            'post' => $this->general->categories($locale),
            'product' => $this->general->guides($locale),
            default => [],
        };

        foreach ($general as $link) {
            $skip[$link['url']] = true;
        }

        return $skip;
    }
}
