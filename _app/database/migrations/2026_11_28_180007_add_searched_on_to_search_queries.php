<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The day of the shop's calendar a search is counted on (ARA-51).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_queries', static function (Blueprint $table): void {
            $table->date('searched_on')->default('1970-01-01');
        });
    }

    public function down(): void
    {
        Schema::table('search_queries', static function (Blueprint $table): void {
            $table->dropColumn('searched_on');
        });
    }
};
