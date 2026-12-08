<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A finding of the SEO report that an editor marked as intended, with the reason (CA-03). The finding itself is computed each
 * time; this row only takes it out of the open count, and deleting it brings it back. Exactly one target column is filled
 * (DBC-31).
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /** target column => referenced table */
    private const array TARGETS = ['product_id' => 'products', 'category_id' => 'categories', 'page_id' => 'pages', 'post_id' => 'posts', 'legal_document_id' => 'legal_documents'];

    public function up(): void
    {
        CheckedTable::create('seo_finding_acknowledgements', static function (Blueprint $table): void {
            $table->id();
            $table->string('problem', 32)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');

            foreach (self::TARGETS as $column => $referenced) {
                $table->unsignedBigInteger($column)->nullable();
            }

            $table->string('reason', 500);
            $table->unsignedBigInteger('acknowledged_by_user_id')->nullable();
            $table->dateTime('created_at');

            foreach (self::TARGETS as $column => $referenced) {
                $table->unique([$column, 'locale', 'problem'], 'uq_seo_ack_'.$column);
                $table->foreign($column, 'fk_seo_ack_'.$column)->references('id')->on($referenced)->cascadeOnDelete();
            }

            $table->foreign('locale', 'fk_seo_ack_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('acknowledged_by_user_id', 'fk_seo_ack_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_seo_ack_one_target' => '(product_id IS NOT NULL) + (category_id IS NOT NULL) + (page_id IS NOT NULL) + (post_id IS NOT NULL) + (legal_document_id IS NOT NULL) = 1',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_finding_acknowledgements');
    }
};
