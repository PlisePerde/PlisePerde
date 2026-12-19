<?php

declare(strict_types=1);

use App\Services\Routing\RedirectManager;
use Database\Seeders\Reference\OldAddressRedirectsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The 153 addresses of the old site that Search Console still lists and that answered 404 lead to the same page under its new address
 * (spec 111, approved by the owner 19.12.2026). An address an editor already redirected keeps its own target.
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
