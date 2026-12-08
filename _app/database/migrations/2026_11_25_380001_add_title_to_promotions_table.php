<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff need a name for an automatic campaign, since it has no code to recognise it by. This internal title is not shown to
 * customers; customer-facing, translated names arrive with the promotion translation table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->string('title', 150)->nullable()->after('kind');
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->dropColumn('title');
        });
    }
};
