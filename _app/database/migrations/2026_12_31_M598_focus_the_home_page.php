<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The home page owns its main search term (spec 111, ADR-0855): a title that names models and prices, section names that do not repeat the
 * titles of other pages, a slider button that stays on the page, and no question that another page answers under the same words. The
 * texts come from `database/seeders/data/home-focus.json`; a value an editor changed since stays as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        /** @var array{home: array<string, array<string, mixed>>, models_summary: array<string, array{0: string, 1: string}>, questions: list<array{0: string, 1: string, 2: string, 3: string, 4: string}>, faq_questions: list<array{0: string, 1: string, 2: string}>} $texts */
        $texts = json_decode((string) file_get_contents(database_path('seeders/data/home-focus.json')), true, 512, JSON_THROW_ON_ERROR);

        foreach ($texts['home'] as $locale => $home) {
            $this->blocks($locale, $home);
            $this->seo($locale, $home);
        }

        $this->questions($texts['questions']);

        foreach ($texts['faq_questions'] as [$locale, $old, $new]) {
            foreach (DB::table('faq_translations')->where('locale', $locale)->get(['id', 'question']) as $row) {
                if ($this->same((string) $row->question, $old)) {
                    DB::table('faq_translations')->where('id', $row->id)->update(['question' => $new, 'updated_at' => now()]);
                }
            }
        }

        // The models page shows the number of colours, no longer the products themselves.
        $models = DB::table('slugs')->where('locale', 'tr')->where('slug', 'plise-perde-modelleri')->pluck('page_id');

        foreach ($texts['models_summary'] as $locale => [$old, $new]) {
            foreach (DB::table('page_translations')->whereIn('page_id', $models)->where('locale', $locale)->get(['id', 'summary']) as $row) {
                DB::table('page_translations')->where('id', $row->id)->update(['summary' => str_replace($old, $new, (string) $row->summary)]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the old texts competed with the home page. */
    public function down(): void {}

    /**
     * @param  array<string, mixed>  $home
     */
    private function blocks(string $locale, array $home): void
    {
        $pages = DB::table('pages')->where('kind', 'home')->pluck('id');

        foreach (DB::table('page_translations')->whereIn('page_id', $pages)->where('locale', $locale)->get(['id', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);

            if (! is_array($document) || ! is_array($document['blocks'] ?? null)) {
                continue;
            }

            foreach ($document['blocks'] as &$block) {
                if ($block['type'] === 'slider') {
                    foreach ($block['slides'] as &$slide) {
                        if (($slide['primary_url'] ?? null) === $home['slider'][0]) {
                            $slide['primary_url'] = $home['slider'][1];
                        }
                    }

                    unset($slide);
                } elseif ($block['type'] === 'categories' && ($block['title'] ?? '') === '') {
                    $block['title'] = $home['models'];
                } elseif ($block['type'] === 'products') {
                    unset($block['link_page_id']);

                    if (($block['title'] ?? null) === $home['prices'][0]) {
                        $block['title'] = $home['prices'][1];
                    }
                } elseif ($block['type'] === 'blog' && ($block['title'] ?? '') === '') {
                    $block['title'] = $home['blog'];
                }
            }

            unset($block);
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => $this->encode($document), 'updated_at' => now()]);
        }
    }

    /**
     * @param  array<string, mixed>  $home
     */
    private function seo(string $locale, array $home): void
    {
        foreach (DB::table('seo_metadata')->where('route_key', 'home')->where('locale', $locale)->get(['id', 'meta_title', 'faq']) as $row) {
            $faq = array_values(array_filter((array) json_decode((string) $row->faq, true), fn (mixed $item): bool => is_array($item) && ! $this->same((string) $item['question'], $home['question'])));

            DB::table('seo_metadata')->where('id', $row->id)->update([
                'meta_title' => $row->meta_title === $home['old_title'] ? $home['title'] : $row->meta_title,
                'faq' => $this->encode($faq),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * The home page keeps its questions; the other pages ask in their own words.
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string}>  $changes  locale, scope (a slug, or `seo` for every page), old question, new question, opening words the answer loses
     */
    private function questions(array $changes): void
    {
        foreach ($changes as [$locale, $scope, $old, $new, $opening]) {
            $rows = DB::table('seo_metadata')->where('locale', $locale)->whereNull('route_key')->whereNotNull('faq');

            if ($scope !== 'seo') {
                $owner = DB::table('slugs')->where('locale', $locale)->where('slug', $scope)->first(['page_id', 'post_id']);

                if ($owner === null) {
                    continue;
                }

                $owner->page_id === null ? $rows->where('post_id', $owner->post_id) : $rows->where('page_id', $owner->page_id);
            }

            foreach ($rows->get(['id', 'faq']) as $row) {
                $changed = false;
                $faq = (array) json_decode((string) $row->faq, true);

                foreach ($faq as &$item) {
                    if (! is_array($item) || ! $this->same((string) ($item['question'] ?? ''), $old)) {
                        continue;
                    }

                    $item['question'] = $new;
                    $item['answer'] = $opening !== '' && str_starts_with((string) $item['answer'], $opening) ? substr((string) $item['answer'], strlen($opening)) : $item['answer'];
                    $changed = true;
                }

                unset($item);

                if ($changed) {
                    DB::table('seo_metadata')->where('id', $row->id)->update(['faq' => $this->encode($faq), 'updated_at' => now()]);
                }
            }
        }
    }

    /** French puts a narrow space before a question mark; which one is stored does not matter. */
    private function same(string $left, string $right): bool
    {
        $plain = static fn (string $text): string => trim((string) preg_replace('/\s+/u', ' ', $text));

        return $plain($left) === $plain($right);
    }

    /**
     * @param  array<mixed>  $value
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
};
