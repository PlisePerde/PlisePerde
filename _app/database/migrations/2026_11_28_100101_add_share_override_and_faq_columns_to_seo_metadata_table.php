<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The share fields a page may override for X/Twitter (SEO-31) and the questions and answers of the SEO panel, which become the
 * visible FAQ of the page and its `FAQPage` node (SD-52). On SQLite adding a foreign key rebuilds the table and drops its
 * CHECKs, so the checks of the creating migrations are written back (see SqliteCheckRebuilder).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const int JSON_BYTES = 65536;

    public function up(): void
    {
        Schema::table('seo_metadata', function (Blueprint $table): void {
            $table->string('twitter_title', 255)->nullable()->after('twitter_card');
            $table->string('twitter_description', 320)->nullable()->after('twitter_title');
            $table->unsignedBigInteger('twitter_media_id')->nullable()->after('twitter_description');
            $table->json('faq')->nullable()->after('schema_override');
        });

        Schema::table('seo_metadata', function (Blueprint $table): void {
            $table->foreign('twitter_media_id', 'fk_seo_metadata_twitter_media')->references('id')->on('media')->nullOnDelete();
        });

        $this->restoreChecks();
    }

    public function down(): void
    {
        Schema::table('seo_metadata', function (Blueprint $table): void {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['twitter_media_id'] : 'fk_seo_metadata_twitter_media');
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('seo_metadata', ['ck_seo_metadata_faq_json']);
        } else {
            DB::statement('ALTER TABLE seo_metadata DROP CHECK ck_seo_metadata_faq_json');
        }

        Schema::table('seo_metadata', function (Blueprint $table): void {
            $table->dropColumn(['twitter_title', 'twitter_description', 'twitter_media_id', 'faq']);
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('seo_metadata', $this->sqliteBaseChecks());
        }
    }

    private function restoreChecks(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE seo_metadata ADD CONSTRAINT ck_seo_metadata_faq_json CHECK (faq IS NULL OR JSON_STORAGE_SIZE(faq) <= '.self::JSON_BYTES.')');

            return;
        }

        SqliteCheckRebuilder::add('seo_metadata', [
            ...$this->sqliteBaseChecks(),
            'ck_seo_metadata_faq_json' => 'faq IS NULL OR (json_valid(faq) AND length(CAST(faq AS BLOB)) <= '.self::JSON_BYTES.')',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function sqliteBaseChecks(): array
    {
        return [
            'ck_seo_metadata_one_target' => '(product_id IS NOT NULL) + (category_id IS NOT NULL) + (page_id IS NOT NULL) + (post_id IS NOT NULL) + (route_key IS NOT NULL) = 1',
            'ck_seo_metadata_schema_override_json' => 'schema_override IS NULL OR (json_valid(schema_override) AND length(CAST(schema_override AS BLOB)) <= '.self::JSON_BYTES.')',
        ];
    }
};
