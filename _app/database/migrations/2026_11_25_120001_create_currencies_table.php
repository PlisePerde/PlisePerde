<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Currencies (docs/04-database/schema/core.md); money columns reference currencies.code.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('currencies', function (Blueprint $table): void {
            $table->id();
            $table->char('code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedTinyInteger('exponent');
            $table->string('symbol', 8);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code', 'uq_currencies_code');
        }, [
            'ck_currencies_is_active' => 'is_active IN (0, 1)',
            'ck_currencies_exponent' => 'exponent BETWEEN 0 AND 4',
            'ck_currencies_code' => 'code = upper(code)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
