<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The dealer application page is gone (14.12.2026, owner's decision): its form now sits on the dealership page, so the old address of every
 * language answers with one 301 to the dealership page of the same language. The SEO rows of the removed page go with it. A redirect that
 * already exists for an old address is kept. Nothing to undo: the redirects are edited in the panel.
 */
return new class extends Migration
{
    private const array OLD_SLUGS = ['tr' => 'bayi-basvurusu', 'en' => 'dealer-application', 'de' => 'haendler-bewerbung', 'fr' => 'candidature-revendeur', 'nl' => 'dealeraanvraag'];

    public function up(): void
    {
        $default = (string) DB::table('locales')->where('is_default', true)->value('code');
        $pageId = DB::table('corporate_pages')->where('corporate_key', 'dealership')->value('page_id');

        if ($pageId !== null) {
            foreach (self::OLD_SLUGS as $locale => $old) {
                $target = DB::table('slugs')->where('page_id', $pageId)->where('locale', $locale)->value('slug');

                if ($target === null) {
                    continue;
                }

                $prefix = $locale === $default ? '/' : '/'.$locale.'/';

                DB::table('redirects')->insertOrIgnore([
                    'locale' => $locale, 'source_path' => $prefix.$old.'/', 'target_path' => $prefix.$target.'/', 'status_code' => 301,
                    'reason' => 'manual', 'hit_count' => 0, 'public_id' => (string) Str::ulid(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        DB::table('seo_metadata')->where('route_key', 'page:dealer.application')->delete();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: a redirect is removed in the panel. */
    public function down(): void {}
};
