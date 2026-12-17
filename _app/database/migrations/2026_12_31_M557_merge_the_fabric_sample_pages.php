<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageTranslation;
use App\Services\Cache\CacheVersions;
use App\Services\Routing\RedirectManager;
use App\Services\Routing\SlugRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The two fabric sample pages become one (user decision 17.12.2026, ADR-0831). The Free Fabric Sample service page keeps its text,
 * FAQ and SEO, takes the sample catalogue and a new address in every language; the separate catalogue page (`/kumas-numuneleri/`) is
 * gone from the code. Both old addresses answer one 301 to the new one, a redirect that led to either is repointed, and every link
 * written in the content goes straight to the new address. The catalogue page's own SEO rows go with its route.
 */
return new class extends Migration
{
    /** The new address of the service page per language. */
    private const array SLUGS = ['tr' => 'ucretsiz-kumas-numuneleri', 'en' => 'free-fabric-samples', 'de' => 'kostenlose-stoffmuster', 'fr' => 'echantillons-de-tissu-gratuits', 'nl' => 'gratis-stofstalen'];

    /** The old address of the catalogue page per language (the removed `samples` route). */
    private const array CATALOGUE_SLUGS = ['tr' => 'kumas-numuneleri', 'en' => 'fabric-samples', 'de' => 'stoffmuster', 'fr' => 'echantillons-de-tissu', 'nl' => 'stofstalen'];

    /** Columns whose stored HTML or block JSON may link a sample page. */
    private const array LINK_COLUMNS = [
        'page_translations' => 'content_blocks',
        'post_translations' => 'content_blocks',
        'product_translations' => 'description',
        'category_translations' => 'lower_text',
        'blog_index_texts' => 'lower_text',
    ];

    public function up(): void
    {
        $pageId = DB::table('service_offerings')->where('offering_key', 'sample')->value('page_id');
        $page = is_numeric($pageId) ? Page::query()->find((int) $pageId) : null;

        if (! $page instanceof Page) {
            return;
        }

        $default = (string) DB::table('locales')->where('is_default', true)->value('code');
        $moves = [];

        foreach (self::SLUGS as $locale => $slug) {
            $old = DB::table('slugs')->where('page_id', $page->id)->where('locale', $locale)->value('slug');
            $title = PageTranslation::query()->where('page_id', $page->id)->where('locale', $locale)->value('title');

            if (! is_string($old) || ! is_string($title)) {
                continue;
            }

            $prefix = $locale === $default ? '/' : '/'.$locale.'/';
            $target = $prefix.$slug.'/';
            app(SlugRegistry::class)->assign($page, $locale, $title, $slug);
            app(RedirectManager::class)->create($prefix.self::CATALOGUE_SLUGS[$locale].'/', $target, 'manual');
            $moves[$prefix.$old.'/'] = $target;
            $moves[$prefix.self::CATALOGUE_SLUGS[$locale].'/'] = $target;
        }

        foreach (self::LINK_COLUMNS as $table => $column) {
            $this->relink($table, $column, $moves);
        }

        DB::table('seo_metadata')->where('route_key', 'page:samples')->delete();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: an address is changed on the Our Services screen, a redirect in the panel. */
    public function down(): void {}

    /**
     * Writes the new address into every stored link to an old one: a quoted href or block field, plain or JSON escaped, with or
     * without an anchor.
     *
     * @param  array<string, string>  $moves  old path => new path
     */
    private function relink(string $table, string $column, array $moves): void
    {
        $patterns = [];

        foreach ($moves as $old => $new) {
            foreach ([[$old, $new], [str_replace('/', '\/', $old), str_replace('/', '\/', $new)]] as [$from, $to]) {
                $patterns['/(\\\\?")'.preg_quote($from, '/').'(#[^"\\\\]*)?(\\\\?")/'] = '${1}'.str_replace('\\', '\\\\', $to).'${2}${3}';
            }
        }

        DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])->chunkById(200, function ($rows) use ($table, $column, $patterns): void {
            foreach ($rows as $row) {
                $before = (string) $row->{$column};
                $after = (string) preg_replace(array_keys($patterns), array_values($patterns), $before);

                if ($after !== $before) {
                    DB::table($table)->where('id', $row->id)->update([$column => $after]);
                }
            }
        });
    }
};
