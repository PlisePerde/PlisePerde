<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option group texts per locale.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('option_group_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('option_group_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);
            $table->text('help_text')->nullable();

            $table->unique(['option_group_id', 'locale'], 'uq_option_group_translations_group_locale');
            $table->foreign('option_group_id', 'fk_option_group_translations_group')->references('id')->on('option_groups')->cascadeOnDelete();
            $table->foreign('locale', 'fk_option_group_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('option_group_translations');
    }
};
