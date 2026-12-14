<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\BlogPagesSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The words of the blog index and the category "Genel" (spec 093). The seeder leaves everything an editor already wrote alone, so a repeat
 * is harmless. Nothing to undo: the categories are removed in the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new BlogPagesSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
