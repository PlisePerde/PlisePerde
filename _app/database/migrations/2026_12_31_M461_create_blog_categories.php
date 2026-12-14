<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The blog categories (spec 093, ADR 0803): a category is a CMS page of the new kind `blog_category` (name, short description, text,
 * address and SEO are the page's own, in every language); what a page cannot hold, its place among the categories, lives in
 * `blog_categories`, and the posts it holds in `blog_category_post` (a post belongs to any number of categories and has at most one
 * primary one). The free text topic of a post translation (`category_label`) goes away: it is replaced by the categories, so a topic is
 * kept in one place only. The migration stops when a post still carries a topic, so no text is lost.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KINDS_BEFORE = "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting', 'catalog_hub', 'catalog', 'info', 'corporate_hub', 'corporate')";

    public function up(): void
    {
        if (Schema::hasColumn('post_translations', 'category_label') && DB::table('post_translations')->whereNotNull('category_label')->where('category_label', '<>', '')->exists()) {
            throw new RuntimeException('Move the topics of the post texts to categories first: a post text still carries a category_label.');
        }

        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting', 'catalog_hub', 'catalog', 'info', 'corporate_hub', 'corporate', 'blog_category')");

        CheckedTable::create('blog_categories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_blog_categories_page');
            $table->index('sort_order', 'ix_blog_categories_sort');
            $table->foreign('page_id', 'fk_blog_categories_page')->references('id')->on('pages')->cascadeOnDelete();
        });

        CheckedTable::create('blog_category_post', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('blog_category_id');
            $table->unsignedBigInteger('post_id');
            $table->boolean('is_primary')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['blog_category_id', 'post_id'], 'uq_blog_category_post');
            $table->index('post_id', 'ix_blog_category_post_post');
            $table->foreign('blog_category_id', 'fk_blog_category_post_category')->references('id')->on('blog_categories')->cascadeOnDelete();
            $table->foreign('post_id', 'fk_blog_category_post_post')->references('id')->on('posts')->cascadeOnDelete();
        });

        // The words of the blog index that are not a post: the introduction, the trust block and the one next step, per language.
        CheckedTable::create('blog_index_texts', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->text('intro')->nullable();
            $table->string('trust_title', 120)->nullable();
            $table->text('trust_text')->nullable();
            $table->string('cta_title', 120)->nullable();
            $table->text('cta_text')->nullable();
            $table->string('cta_label', 60)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('locale', 'uq_blog_index_texts_locale');
            $table->foreign('locale', 'fk_blog_index_texts_locale')->references('code')->on('locales')->restrictOnDelete();
        });

        if (Schema::hasColumn('post_translations', 'category_label')) {
            Schema::table('post_translations', static fn (Blueprint $table) => $table->dropColumn('category_label'));
        }
    }

    public function down(): void
    {
        if (DB::table('pages')->where('kind', 'blog_category')->exists()) {
            throw new RuntimeException('Delete the blog category pages in the panel before rolling this migration back.');
        }

        Schema::table('post_translations', static fn (Blueprint $table) => $table->string('category_label', 80)->nullable());
        Schema::dropIfExists('blog_index_texts');
        Schema::dropIfExists('blog_category_post');
        Schema::dropIfExists('blog_categories');
        $this->replaceKinds(self::KINDS_BEFORE);
    }

    private function replaceKinds(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('pages', ['ck_pages_kind']);
            SqliteCheckRebuilder::add('pages', ['ck_pages_kind' => $expression]);

            return;
        }

        DB::statement('ALTER TABLE pages DROP CHECK ck_pages_kind');
        DB::statement('ALTER TABLE pages ADD CONSTRAINT ck_pages_kind CHECK ('.$expression.')');
    }
};
