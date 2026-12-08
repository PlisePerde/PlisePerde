<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-2.1.06.a: the note that a colour may differ slightly between production lots, written per language and shown next to the
 * chosen fabric colour. Free text, optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('option_translations', function (Blueprint $table): void {
            $table->string('lot_note', 500)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('option_translations', function (Blueprint $table): void {
            $table->dropColumn('lot_note');
        });
    }
};
