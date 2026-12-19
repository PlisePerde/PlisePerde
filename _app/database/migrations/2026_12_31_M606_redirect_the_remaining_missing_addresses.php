<?php

declare(strict_types=1);

use App\Services\Routing\RedirectManager;
use Database\Seeders\Reference\OldAddressRedirectsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The rest of the addresses Search Console lists as 404 (19.12.2026, approved by the owner): a doubled language code, a Turkish page name
 * behind a foreign language code, foreign cities and old spellings. The province and district pages exist in Turkish only, so every
 * language code in front of one leads to the Turkish page. Each pair is a row of the Redirects screen; an editor's own row stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        // An empty database has no page to lead to; its seeder adds them later.
        if (! DB::table('slugs')->where('slug', 'honeycomb-plise-perde')->exists()) {
            return;
        }

        app(OldAddressRedirectsSeeder::class)->run(app(RedirectManager::class));
    }

    /** The redirects stay: search results still point at the old addresses. */
    public function down(): void {}
};
