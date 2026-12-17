<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The shop's own author page reads `/yazar/plise-perde-ekibi/` and the same in every language (user decision 17.12.2026, ADR-0830). The
 * account is found by its public id; an address word an editor has already written is kept, and nothing happens where the account is
 * missing. The old address with the public id answers 301 to the new one in the controller, so no redirect row is needed.
 */
return new class extends Migration
{
    private const string AUTHOR = '01M8M73GZW2NB75YJ3J7WZ4ACW';

    private const array SLUGS = ['tr' => 'plise-perde-ekibi', 'en' => 'plise-perde-team', 'de' => 'plise-perde-team', 'fr' => 'equipe-plise-perde', 'nl' => 'plise-perde-team'];

    public function up(): void
    {
        $userId = DB::table('users')->where('public_id', self::AUTHOR)->value('id');

        if ($userId === null) {
            return;
        }

        $locales = DB::table('locales')->pluck('code')->all();

        foreach (self::SLUGS as $locale => $slug) {
            $taken = DB::table('author_profiles')->where('locale', $locale)->where('slug', $slug)->where('user_id', '!=', $userId)->exists();

            if (! in_array($locale, $locales, true) || $taken) {
                continue;
            }

            $row = DB::table('author_profiles')->where('user_id', $userId)->where('locale', $locale)->first();

            if ($row === null) {
                DB::table('author_profiles')->insert(['user_id' => $userId, 'locale' => $locale, 'bio' => null, 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
            } elseif ($row->slug === null) {
                DB::table('author_profiles')->where('id', $row->id)->update(['slug' => $slug, 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        $userId = DB::table('users')->where('public_id', self::AUTHOR)->value('id');

        foreach (self::SLUGS as $locale => $slug) {
            DB::table('author_profiles')->where('user_id', $userId)->where('locale', $locale)->where('slug', $slug)->whereNull('bio')->delete();
            DB::table('author_profiles')->where('user_id', $userId)->where('locale', $locale)->where('slug', $slug)->update(['slug' => null]);
        }
    }
};
