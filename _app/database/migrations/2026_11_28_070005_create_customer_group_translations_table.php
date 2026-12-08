<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer group names per locale (B2B-01, ADR-0008). `customer_groups.name` stays the staff name and the fallback.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('customer_group_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_group_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);

            $table->unique(['customer_group_id', 'locale'], 'uq_customer_group_translations_group_locale');
            $table->foreign('customer_group_id', 'fk_customer_group_translations_group')->references('id')->on('customer_groups')->cascadeOnDelete();
            $table->foreign('locale', 'fk_customer_group_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_group_translations');
    }
};
