<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The optional end of a short campaign link (BY-03): after this moment the address answers 410. Empty means no end. Only short
 * link rows use it. Additive: nothing is rewritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slugs', static function (Blueprint $table): void {
            $table->dateTime('expires_at')->nullable()->after('last_clicked_at');
        });
    }

    public function down(): void
    {
        Schema::table('slugs', static function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });
    }
};
