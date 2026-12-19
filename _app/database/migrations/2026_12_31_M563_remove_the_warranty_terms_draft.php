<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "Warranty Terms" draft is removed (user decision 18.12.2026): the published warranty and after-sales page already answers that
 * question (one place per subject, ADR-0802), and the draft was never served, linked or indexed, so its addresses get no redirect. Only a
 * page still in draft is removed; its translations, SEO rows and revisions follow it by cascade, its slugs are deleted first (restrict).
 */
return new class extends Migration
{
    private const string SLUG = 'garanti-kosullari';

    public function up(): void
    {
        $pageId = DB::table('slugs')->join('pages', 'pages.id', '=', 'slugs.page_id')
            ->where('slugs.slug', self::SLUG)->where('pages.status', 'draft')->value('pages.id');

        if ($pageId === null) {
            return;
        }

        DB::transaction(static function () use ($pageId): void {
            DB::table('menu_items')->where('page_id', $pageId)->delete();
            DB::table('slugs')->where('page_id', $pageId)->delete();
            DB::table('pages')->where('id', $pageId)->delete();
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the draft held no text of record. */
    public function down(): void {}
};
