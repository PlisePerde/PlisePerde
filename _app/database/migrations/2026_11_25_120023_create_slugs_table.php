<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Central slug registry (docs/04-database/schema/core.md, ADR-0004): one row per (locale, slug), exactly one target.
 * page_id and post_id get their foreign keys with the content tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('slugs', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('slug', 160)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('page_id')->nullable();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->string('route_key', 64)->collation('utf8mb4_0900_bin')->nullable();
            $table->string('short_link_target', 2048)->nullable();
            $table->boolean('is_reserved')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['locale', 'slug'], 'uq_slugs_locale_slug');
            $table->unique(['product_id', 'locale'], 'uq_slugs_product_locale');
            $table->unique(['category_id', 'locale'], 'uq_slugs_category_locale');
            $table->foreign('locale', 'fk_slugs_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('product_id', 'fk_slugs_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('category_id', 'fk_slugs_category')->references('id')->on('categories')->restrictOnDelete();
        }, [
            'ck_slugs_is_reserved' => 'is_reserved IN (0, 1)',
            'ck_slugs_length' => 'length(slug) BETWEEN 1 AND 160',
            'ck_slugs_canonical' => $this->canonicalCheck(),
            'ck_slugs_one_target' => '((product_id IS NOT NULL) + (category_id IS NOT NULL) + (page_id IS NOT NULL) + (post_id IS NOT NULL) + (route_key IS NOT NULL) + (short_link_target IS NOT NULL)) = 1',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('slugs');
    }

    private function canonicalCheck(): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return "slug NOT GLOB '*[^a-z0-9-]*' AND slug NOT GLOB '-*' AND slug NOT GLOB '*-' AND slug NOT LIKE '%--%'";
        }

        return "REGEXP_LIKE(slug, '^[a-z0-9]+(-[a-z0-9]+)*$', 'c')";
    }
};
