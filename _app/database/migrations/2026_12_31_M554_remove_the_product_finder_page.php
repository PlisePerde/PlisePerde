<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The product finder page is gone for good (user decision 17.12.2026, ADR-0829). It has no successor (the home page's fabric finder is
 * a block of that page), so the old address of every language answers 410 rather than a redirect (URL-51). A redirect that already led
 * to the old address answers 410 too, so no chain is sent. The SEO rows of the removed page go with it. Nothing to undo: a redirect is
 * edited in the panel. A fresh database (no locale yet) has no old address to retire.
 */
return new class extends Migration
{
    private const array OLD_SLUGS = ['tr' => 'hangi-plise-bana-uygun', 'en' => 'which-blind-suits-me', 'de' => 'welches-plissee-passt', 'fr' => 'quel-store-choisir', 'nl' => 'welk-gordijn-past'];

    private const int GONE = 410;

    public function up(): void
    {
        $default = (string) DB::table('locales')->where('is_default', true)->value('code');

        if ($default === '') {
            return;
        }

        foreach (self::OLD_SLUGS as $locale => $slug) {
            $this->gone($locale, ($locale === $default ? '/' : '/'.$locale.'/').$slug.'/');
        }

        DB::table('seo_metadata')->where('route_key', 'page:finder')->delete();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: a redirect is removed in the panel. */
    public function down(): void {}

    private function gone(string $locale, string $oldPath): void
    {
        $answer = ['target_path' => null, 'status_code' => self::GONE, 'updated_at' => now()];

        DB::table('redirects')->where('target_path', $oldPath)->update($answer);

        if (DB::table('redirects')->where('source_path', $oldPath)->exists()) {
            DB::table('redirects')->where('source_path', $oldPath)->update([...$answer, 'reason' => 'manual']);

            return;
        }

        DB::table('redirects')->insert([
            ...$answer, 'locale' => $locale, 'source_path' => $oldPath, 'reason' => 'manual', 'hit_count' => 0, 'public_id' => (string) Str::ulid(), 'created_at' => now(),
        ]);
    }
};
