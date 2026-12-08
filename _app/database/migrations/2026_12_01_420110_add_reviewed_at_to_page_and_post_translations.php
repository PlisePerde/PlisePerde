<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "Reviewed" step of the translation flow (translation.md 10.1, step 3): when a native speaker checked this language of a page or
 * post. Empty means not reviewed; a change of the text empties it again. Additive.
 */
return new class extends Migration
{
    private const array TABLES = ['page_translations', 'post_translations'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, static fn (Blueprint $table) => $table->dateTime('reviewed_at')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, static fn (Blueprint $table) => $table->dropColumn('reviewed_at'));
        }
    }
};
