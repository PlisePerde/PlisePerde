<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the shop took personal data out of a customer's text, so the page can say it was edited (AB-01), and the shop's own
 * note on a dealer application, which no message ever carries (W-01). Additive.
 */
return new class extends Migration
{
    private const array REDACTED = ['reviews', 'store_reviews', 'product_questions'];

    public function up(): void
    {
        foreach (self::REDACTED as $table) {
            Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->dateTime('redacted_at')->nullable());
        }

        Schema::table('dealer_applications', static fn (Blueprint $table) => $table->string('internal_note', 2000)->nullable());
    }

    public function down(): void
    {
        foreach (self::REDACTED as $table) {
            Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->dropColumn('redacted_at'));
        }

        Schema::table('dealer_applications', static fn (Blueprint $table) => $table->dropColumn('internal_note'));
    }
};
