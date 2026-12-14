<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The search description of eight province pages rewritten on 14.12.2026 is a few words longer (the length rule of the search texts asks for
 * at least 140 characters). The text is in `database/seeders/data/service-regions.json`; a description that is already 140 characters or longer
 * (an editor's own) is left alone. Nothing to undo.
 */
return new class extends Migration
{
    private const array SLUGS = ['burdur-plise-perde', 'osmaniye-plise-perde', 'hatay-plise-perde', 'tunceli-plise-perde', 'usak-plise-perde', 'van-plise-perde', 'yozgat-plise-perde', 'zonguldak-plise-perde'];

    public function up(): void
    {
        /** @var array{regions: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/service-regions.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($data['regions'] as $row) {
            if (! in_array($row['slug'], self::SLUGS, true)) {
                continue;
            }

            $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', $row['slug'])->value('page_id');

            if ($pageId !== null) {
                DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->whereRaw('length(meta_description) < 140')->update(['meta_description' => $row['meta_description'], 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the page texts are edited in the panel. */
    public function down(): void {}
};
