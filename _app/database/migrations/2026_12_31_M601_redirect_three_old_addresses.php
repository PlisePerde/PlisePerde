<?php

declare(strict_types=1);

use App\Services\Routing\RedirectManager;
use Database\Seeders\Reference\OldAddressRedirectsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Three addresses of the old site that still bring visitors lead to their page on this one (spec 111, owner's choice 19.12.2026). They
 * are ordinary redirects: the panel lists them and an editor may change them.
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
