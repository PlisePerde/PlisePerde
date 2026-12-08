<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-language SEO fields of one content item or one fixed route (docs/04-database/schema/content.md `seo_metadata`, SCN-03).
 * Exactly one target column is set; an empty field inherits the title template or the content itself (SEO-01, SEO-02).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('seo_metadata', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('page_id')->nullable();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->string('route_key', 64)->nullable();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('canonical_override', 2048)->nullable();
            $table->string('og_title', 255)->nullable();
            $table->string('og_description', 320)->nullable();
            $table->unsignedBigInteger('og_media_id')->nullable();
            $table->string('twitter_card', 32)->nullable();
            $table->boolean('robots_index')->default(true);
            $table->boolean('robots_follow')->default(true);
            $table->boolean('robots_nosnippet')->default(false);
            $table->smallInteger('robots_max_snippet')->nullable();
            $table->boolean('robots_noarchive')->default(false);
            $table->boolean('include_in_sitemap')->default(true);
            $table->boolean('markdown_mirror_enabled')->default(true);
            $table->boolean('include_in_llms_txt')->default(true);
            $table->string('focus_keyword', 100)->nullable();
            $table->json('schema_override')->nullable();
            $table->dateTime('content_modified_at')->nullable();
            $table->datetimes();

            $table->unique(['product_id', 'locale'], 'uq_seo_metadata_product_locale');
            $table->unique(['category_id', 'locale'], 'uq_seo_metadata_category_locale');
            $table->unique(['page_id', 'locale'], 'uq_seo_metadata_page_locale');
            $table->unique(['post_id', 'locale'], 'uq_seo_metadata_post_locale');
            $table->unique(['route_key', 'locale'], 'uq_seo_metadata_route_locale');
            $table->foreign('product_id', 'fk_seo_metadata_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('category_id', 'fk_seo_metadata_category')->references('id')->on('categories')->cascadeOnDelete();
            $table->foreign('page_id', 'fk_seo_metadata_page')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('post_id', 'fk_seo_metadata_post')->references('id')->on('posts')->cascadeOnDelete();
            $table->foreign('locale', 'fk_seo_metadata_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('og_media_id', 'fk_seo_metadata_og_media')->references('id')->on('media')->nullOnDelete();
        }, [
            'ck_seo_metadata_one_target' => '(product_id IS NOT NULL) + (category_id IS NOT NULL) + (page_id IS NOT NULL) + (post_id IS NOT NULL) + (route_key IS NOT NULL) = 1',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_metadata');
    }
};
