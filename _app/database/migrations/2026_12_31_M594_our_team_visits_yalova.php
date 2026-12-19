<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Our own team visits Yalova (owner's answer, 19.12.2026): the settings already named the province, the texts did not. The pages of Yalova
 * and its districts said nobody comes, the two overview pages and the home page's question counted five provinces. The sentences are
 * replaced one by one from `database/seeders/data/yalova-visits.json`, so words an editor changed since stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        /** @var array{overview: list<array{0: string, 1: string}>, regions: array<string, list<array{0: string, 1: string}>>, home: array<string, array{0: string, 1: string}>} $texts */
        $texts = json_decode((string) file_get_contents(database_path('seeders/data/yalova-visits.json')), true, 512, JSON_THROW_ON_ERROR);

        $yalova = DB::table('provinces')->where('official_code', '77')->value('id');

        if ($yalova !== null) {
            // The other visited provinces are served in two to four working days, Yalova too.
            DB::table('service_regions')->where('province_id', $yalova)->update(['delivery_min_days' => 2, 'delivery_max_days' => 4]);

            foreach (DB::table('service_regions')->where('province_id', $yalova)->get(['page_id', 'place_name']) as $region) {
                $this->rewritePage((int) $region->page_id, $texts['regions'][$region->place_name] ?? []);
            }
        }

        $overviews = DB::table('pages')->where('kind', 'service_region_hub')->pluck('id')->merge(DB::table('service_regions')->where('level', 'country')->pluck('page_id'));

        foreach ($overviews as $pageId) {
            $this->rewritePage((int) $pageId, $texts['overview']);
        }

        foreach ($texts['home'] as $locale => $pair) {
            $this->rewrite('seo_metadata', DB::table('seo_metadata')->where('route_key', 'home')->where('locale', $locale)->pluck('id')->all(), ['faq'], [$pair]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the old sentences were wrong. */
    public function down(): void {}

    /**
     * @param  list<array{0: string, 1: string}>  $pairs
     */
    private function rewritePage(int $pageId, array $pairs): void
    {
        $this->rewrite('page_translations', DB::table('page_translations')->where('page_id', $pageId)->where('locale', 'tr')->pluck('id')->all(), ['summary', 'content_blocks'], $pairs);
        $this->rewrite('seo_metadata', DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->pluck('id')->all(), ['meta_title', 'meta_description', 'faq'], $pairs);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @param  list<string>  $columns
     * @param  list<array{0: string, 1: string}>  $pairs
     */
    private function rewrite(string $table, array $ids, array $columns, array $pairs): void
    {
        // The editor stores an apostrophe as an entity in the paragraphs and as itself everywhere else. One pass, so no new text is replaced again.
        $map = [];

        foreach ($pairs as [$from, $to]) {
            $map[$from] = $to;
            $map[str_replace("'", '&#039;', $from)] = str_replace("'", '&#039;', $to);
        }

        $replace = static fn (string $text): string => strtr($text, $map);

        foreach (DB::table($table)->whereIn('id', $ids)->get(['id', ...$columns]) as $row) {
            $changes = [];

            foreach ($columns as $column) {
                $value = $row->{$column};

                if (! is_string($value)) {
                    continue;
                }

                $document = in_array($column, ['content_blocks', 'faq'], true) ? json_decode($value, true) : null;

                if (is_array($document)) {
                    array_walk_recursive($document, static function (mixed &$text) use ($replace): void {
                        $text = is_string($text) ? $replace($text) : $text;
                    });
                }

                $new = is_array($document) ? json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : $replace($value);

                if ($new !== $value) {
                    $changes[$column] = $new;
                }
            }

            if ($changes !== []) {
                DB::table($table)->where('id', $row->id)->update($changes + ['updated_at' => now()]);
            }
        }
    }
};
