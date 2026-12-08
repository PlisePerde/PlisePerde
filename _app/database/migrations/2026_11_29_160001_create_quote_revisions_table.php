<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The offers a revised quote replaced (O-03): one append-only row per earlier price, so what the member was told stays on record.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        CheckedTable::create('quote_revisions', static function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quote_id');
            $table->unsignedSmallInteger('revision_no');
            $table->bigInteger('unit_price_minor');
            $table->unsignedInteger('quantity');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->dateTime('quoted_at');
            $table->dateTime('valid_until');
            $table->unsignedBigInteger('quoted_by_user_id')->nullable();
            $table->string('reason', 500);
            $table->dateTime('replaced_at');
            $table->unsignedBigInteger('replaced_by_user_id')->nullable();

            $table->unique(['quote_id', 'revision_no'], 'uq_quote_revisions_number');
            $table->foreign('quote_id', 'fk_quote_revisions_quote')->references('id')->on('quotes')->cascadeOnDelete();
            $table->foreign('currency_code', 'fk_quote_revisions_currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('quoted_by_user_id', 'fk_quote_revisions_quoted_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('replaced_by_user_id', 'fk_quote_revisions_replaced_by')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_quote_revisions_price' => 'unit_price_minor > 0',
            'ck_quote_revisions_quantity' => 'quantity > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_revisions');
    }
};
