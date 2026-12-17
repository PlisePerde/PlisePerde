<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An author page can read with a name instead of the public id (`/yazar/plise-perde-ekibi/`, ADR-0830): the address word per language
 * sits beside the biography, unique in its language. A row may now carry only the address word, so the biography becomes optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('author_profiles', static function (Blueprint $table): void {
            $table->string('bio', 600)->nullable()->change();
            $table->string('slug', 80)->nullable();
            $table->unique(['locale', 'slug'], 'uq_author_profiles_locale_slug');
        });
    }

    public function down(): void
    {
        Schema::table('author_profiles', static function (Blueprint $table): void {
            $table->dropUnique('uq_author_profiles_locale_slug');
            $table->dropColumn('slug');
        });
    }
};
