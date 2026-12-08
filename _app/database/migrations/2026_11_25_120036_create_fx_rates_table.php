<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exchange rates as rational numbers, append only: 1 base unit = numerator / denominator quote units (BLG-14…BLG-17).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('fx_rates', function (Blueprint $table): void {
            $table->id();
            $table->char('base_currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->char('quote_currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->string('rate_kind', 32);
            $table->unsignedBigInteger('rate_numerator');
            $table->unsignedBigInteger('rate_denominator');
            $table->date('rate_date');
            $table->string('source', 32);
            $table->dateTime('fetched_at');
            $table->boolean('is_stale')->default(false);
            $table->unsignedBigInteger('created_by_user_id')->nullable();

            $table->unique(['base_currency_code', 'quote_currency_code', 'rate_kind', 'rate_date'], 'uq_fx_rates_pair_kind_date');
            $table->foreign('base_currency_code', 'fk_fx_rates_base')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('quote_currency_code', 'fk_fx_rates_quote')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_fx_rates_user')->references('id')->on('users')->restrictOnDelete();
        }, [
            'ck_fx_rates_is_stale' => 'is_stale IN (0, 1)',
            'ck_fx_rates_positive' => 'rate_numerator > 0 AND rate_denominator > 0',
            'ck_fx_rates_pair' => 'base_currency_code <> quote_currency_code',
            'ck_fx_rates_kind' => "rate_kind IN ('forex_buying', 'forex_selling', 'banknote_buying', 'banknote_selling')",
            'ck_fx_rates_source' => "source IN ('tcmb_evds', 'manual')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_rates');
    }
};
