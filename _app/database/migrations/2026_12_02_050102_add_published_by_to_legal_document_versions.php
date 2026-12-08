<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who published a legal text (YSL-10, TK-1552). For a planned publication it is the person who planned it. The foreign key is
 * added only on MySQL: SQLite would rebuild the table for it and drop its CHECK constraints and triggers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_document_versions', function (Blueprint $table): void {
            $table->unsignedBigInteger('published_by_user_id')->nullable();

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('published_by_user_id', 'fk_legal_versions_publisher')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('legal_document_versions', 'published_by_user_id')) {
            Schema::table('legal_document_versions', function (Blueprint $table): void {
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign('fk_legal_versions_publisher');
                }

                $table->dropColumn('published_by_user_id');
            });
        }
    }
};
