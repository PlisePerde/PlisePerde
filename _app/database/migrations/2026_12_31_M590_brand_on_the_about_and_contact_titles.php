<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Seo\TitleSeparator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The titles of the about and the contact pages end with the brand (owner's decision 19.12.2026, ADR-0852): "Hakkımızda: … | Plise Perde".
 * The brand is the general setting; the wording an editor wrote stays and only the brand is added after the pipe. A title that already
 * ends with the brand is left alone. Every language, none is wider than the search result's limit (measured with SerpTitleWidth).
 */
return new class extends Migration
{
    public function up(): void
    {
        $brand = trim((string) json_decode((string) DB::table('settings')->where('group', 'general')->where('name', 'brand_name')->value('payload'), true));

        if ($brand === '') {
            return;
        }

        $aboutIds = $this->aboutPageIds();
        $rows = DB::table('seo_metadata')
            ->where(static fn ($query) => $query->where('route_key', 'page:contact')->orWhereIn('page_id', $aboutIds))
            ->whereNotNull('meta_title')
            ->get(['id', 'meta_title']);

        foreach ($rows as $row) {
            $title = trim((string) $row->meta_title);

            if ($title === '' || str_ends_with($title, $brand)) {
                continue;
            }

            DB::table('seo_metadata')->where('id', $row->id)->update(['meta_title' => $title.TitleSeparator::GLUE.$brand, 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @return list<int>
     */
    private function aboutPageIds(): array
    {
        return DB::table('slugs')->where('locale', 'tr')->where('slug', 'hakkimizda')->pluck('page_id')->map(intval(...))->all();
    }
};
