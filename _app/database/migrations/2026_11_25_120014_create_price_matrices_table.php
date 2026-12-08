<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Width x height price matrices; Excel import creates a draft first (catalog.md §3).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('price_matrices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);
            $table->string('status', 32)->default('draft');
            $table->dateTime('imported_at')->nullable();
            $table->unsignedBigInteger('imported_by_user_id')->nullable();
            $table->string('source_file_name', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['product_id', 'code_key'], 'uq_price_matrices_product_code');
            $table->foreign('product_id', 'fk_price_matrices_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('imported_by_user_id', 'fk_price_matrices_user')->references('id')->on('users')->restrictOnDelete();
        }, [
            'ck_price_matrices_status' => "status IN ('draft', 'active', 'archived')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('price_matrices');
    }
};
