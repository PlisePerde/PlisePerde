<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Storefront texts the shop replaced in the panel, one per language and key (ADR-0334). The language files stay the
 * default; deleting a row brings the default back.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('text_overrides', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin')->unique('uq_text_overrides_public_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('text_key', 191);
            $table->string('value', 2000);
            $table->datetimes();

            $table->unique(['locale', 'text_key'], 'uq_text_overrides_key');
            $table->foreign('locale', 'fk_text_overrides_locale')->references('code')->on('locales')->cascadeOnUpdate()->restrictOnDelete();
        }, []);
    }

    public function down(): void
    {
        Schema::dropIfExists('text_overrides');
    }
};
