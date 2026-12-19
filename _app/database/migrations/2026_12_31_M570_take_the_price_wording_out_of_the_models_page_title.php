<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The models page's title tag no longer names square-metre prices (user decision 18.12.2026, ADR-0840): the prices page owns the
 * "m² price" searches and two pages competing for them would weaken both. The models title names what only that page offers, the
 * comparison and the selection guide, in every active language from the reference seeder data. The description keeps the square-metre
 * price as one of the things compared.
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-modelleri';

    public function up(): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SLUG)->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array{locales: array<string, array{meta_title: string}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/info-pages/models.json')), true, flags: JSON_THROW_ON_ERROR);
        $locales = DB::table('locales')->pluck('code')->all();

        foreach (array_intersect_key($definition['locales'], array_flip($locales)) as $locale => $row) {
            DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->update(['meta_title' => $row['meta_title'], 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: an editor changes the title on the page's SEO screen. */
    public function down(): void {}
};
