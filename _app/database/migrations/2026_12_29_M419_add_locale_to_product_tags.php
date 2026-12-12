<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tags per language: a tag now belongs to one language (the page, the structured data and the Markdown mirror show the tags of the page's own
 * language). The tags that exist stay in the default language; a row written without a language is a default-language tag. The bulk price
 * scope and the campaign targeting keep matching by the tag text, which they pick from the default language's list.
 */
return new class extends Migration
{
    public function up(): void
    {
        $default = (string) (DB::table('locales')->where('is_default', true)->value('code') ?? 'tr');

        Schema::table('product_tags', function (Blueprint $table) use ($default): void {
            $table->string('locale', 8)->default($default);
        });

        // The new key goes in before the old one goes out: the foreign key of product_id needs an index at every moment (MariaDB refuses 1553 otherwise).
        Schema::table('product_tags', function (Blueprint $table): void {
            $table->unique(['product_id', 'locale', 'tag'], 'uq_product_tags_locale_pair');
            $table->foreign('locale', 'fk_product_tags_locale')->references('code')->on('locales')->restrictOnDelete();
        });

        Schema::table('product_tags', function (Blueprint $table): void {
            $table->dropUnique('uq_product_tags_pair');
        });
    }

    public function down(): void
    {
        Schema::table('product_tags', function (Blueprint $table): void {
            $table->dropForeign('fk_product_tags_locale');
            $table->dropUnique('uq_product_tags_locale_pair');
        });

        $default = (string) (DB::table('locales')->where('is_default', true)->value('code') ?? 'tr');
        DB::table('product_tags')->where('locale', '!=', $default)->delete();

        Schema::table('product_tags', function (Blueprint $table): void {
            $table->dropColumn('locale');
            $table->unique(['product_id', 'tag'], 'uq_product_tags_pair');
        });
    }
};
