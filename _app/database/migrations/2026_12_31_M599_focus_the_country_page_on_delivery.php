<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The country page speaks about delivery only (spec 111, ADR-0855): how long it takes, what the box holds, where the team goes. The
 * provinces hang under the service regions list instead, and the sentences that promised a list of provinces on it point there.
 */
return new class extends Migration
{
    public function up(): void
    {
        /** @var array{country: array{old_summary: string, summary: string, old_first_heading: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, old: string, answer: string}>}, list_links: array{pages: list<string>, anchors: array<string, string>}} $texts */
        $texts = json_decode((string) file_get_contents(database_path('seeders/data/region-delivery-focus.json')), true, 512, JSON_THROW_ON_ERROR);

        $countries = DB::table('service_regions')->where('level', 'country')->pluck('page_id');
        DB::table('service_regions')->where('level', 'province')->whereIn('parent_page_id', $countries)->update(['parent_page_id' => null, 'updated_at' => now()]);

        foreach ($countries as $pageId) {
            $this->country((int) $pageId, $texts['country']);
        }

        $this->listLinks($texts['list_links']);

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the page no longer lists the provinces. */
    public function down(): void {}

    /**
     * @param  array{old_summary: string, summary: string, old_first_heading: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, old: string, answer: string}>}  $country
     */
    private function country(int $pageId, array $country): void
    {
        foreach (DB::table('page_translations')->where('page_id', $pageId)->where('locale', 'tr')->get(['id', 'summary', 'content_blocks']) as $row) {
            $document = (array) json_decode((string) $row->content_blocks, true);
            $isOld = ($document['blocks'][0]['text'] ?? null) === $country['old_first_heading'];

            DB::table('page_translations')->where('id', $row->id)->update([
                'summary' => $row->summary === $country['old_summary'] ? $country['summary'] : $row->summary,
                'content_blocks' => $isOld ? $this->encode(['blocks' => $country['blocks']] + $document) : $row->content_blocks,
                'updated_at' => now(),
            ]);
        }

        foreach (DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->get(['id', 'faq']) as $row) {
            $faq = (array) json_decode((string) $row->faq, true);

            foreach ($faq as &$item) {
                foreach ($country['faq'] as $change) {
                    if ($item['question'] === $change['question'] && $item['answer'] === $change['old']) {
                        $item['answer'] = $change['answer'];
                    }
                }
            }

            unset($item);
            DB::table('seo_metadata')->where('id', $row->id)->update(['faq' => $this->encode($faq), 'updated_at' => now()]);
        }
    }

    /**
     * @param  array{pages: list<string>, anchors: array<string, string>}  $links
     */
    private function listLinks(array $links): void
    {
        $map = [];

        foreach ($links['anchors'] as $from => $to) {
            $map['<a href="/turkiye-plise-perde/" rel="noopener noreferrer">'.$from.'</a>'] = '<a href="/hizmet-bolgeleri/" rel="noopener noreferrer">'.$to.'</a>';
        }

        $pages = DB::table('slugs')->where('locale', 'tr')->whereIn('slug', $links['pages'])->pluck('page_id');

        foreach (DB::table('page_translations')->whereIn('page_id', $pages)->where('locale', 'tr')->get(['id', 'content_blocks']) as $row) {
            $document = (array) json_decode((string) $row->content_blocks, true);

            array_walk_recursive($document, static function (mixed &$text) use ($map): void {
                $text = is_string($text) ? strtr($text, $map) : $text;
            });

            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => $this->encode($document), 'updated_at' => now()]);
        }
    }

    /**
     * @param  array<mixed>  $value
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
};
