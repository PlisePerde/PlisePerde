<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Content\PageBlocks;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The video information page (spec 110, user decision 19.12.2026): `videos` joins the keys of `info_pages`, and the page exists in every
 * active language under its address (`plise-perde-video` and the four language forms). Only the page's name and address are written
 * here; its introduction, article, questions and search text are the editor's (they wait for the content go-ahead). An address or a
 * language that is already taken is left alone.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KEYS_BEFORE = "info_key IN ('faq', 'features', 'price_calculator', 'prices', 'colours', 'varieties', 'models', 'reviews')";

    private const string KEYS_AFTER = "info_key IN ('faq', 'features', 'price_calculator', 'prices', 'colours', 'varieties', 'models', 'reviews', 'videos')";

    public function up(): void
    {
        $this->replaceKeys(self::KEYS_AFTER);

        if (DB::table('info_pages')->where('info_key', 'videos')->exists()) {
            return;
        }

        /** @var array{kind: string, locales: array<string, array{title: string, slug: string}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/info-pages/videos.json')), true, flags: JSON_THROW_ON_ERROR);
        $active = DB::table('locales')->where('is_active', true)->pluck('code')->all();
        $rows = array_intersect_key($definition['locales'], array_flip($active));
        $now = now();

        DB::transaction(function () use ($definition, $rows, $now): void {
            $pageId = DB::table('pages')->insertGetId([
                'public_id' => Str::upper((string) Str::ulid()), 'kind' => $definition['kind'], 'template_key' => Page::TEMPLATE_DEFAULT,
                'status' => 'published', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('info_pages')->insert(['page_id' => $pageId, 'info_key' => 'videos', 'created_at' => $now, 'updated_at' => $now]);

            foreach ($rows as $locale => $row) {
                if (DB::table('slugs')->where('locale', $locale)->where('slug', $row['slug'])->exists()) {
                    continue;
                }

                DB::table('page_translations')->insert([
                    'page_id' => $pageId, 'locale' => $locale, 'title' => $row['title'], 'summary' => null,
                    'content_blocks' => json_encode(PageBlocks::document([]), JSON_THROW_ON_ERROR), 'content_version' => PageBlocks::VERSION,
                    'is_ready' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('slugs')->insert(['locale' => $locale, 'slug' => $row['slug'], 'page_id' => $pageId, 'is_reserved' => false, 'created_at' => $now, 'updated_at' => $now]);
            }
        });
    }

    public function down(): void
    {
        $pageId = DB::table('info_pages')->where('info_key', 'videos')->value('page_id');

        if ($pageId !== null) {
            DB::table('slugs')->where('page_id', $pageId)->delete();
            DB::table('pages')->where('id', $pageId)->delete();
        }

        $this->replaceKeys(self::KEYS_BEFORE);
    }

    private function replaceKeys(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('info_pages', ['ck_info_pages_key']);
            SqliteCheckRebuilder::add('info_pages', ['ck_info_pages_key' => $expression]);

            return;
        }

        DB::statement('ALTER TABLE info_pages DROP CHECK ck_info_pages_key');
        DB::statement('ALTER TABLE info_pages ADD CONSTRAINT ck_info_pages_key CHECK ('.$expression.')');
    }
};
