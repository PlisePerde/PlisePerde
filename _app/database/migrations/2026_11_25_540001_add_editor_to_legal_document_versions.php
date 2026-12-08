<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who wrote or last edited a legal text, so the approval can be recorded by someone else (YSL-07). The foreign key is added
 * only on MySQL: SQLite would rebuild the table for it and drop its CHECK constraints.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_document_versions', function (Blueprint $table): void {
            $table->unsignedBigInteger('edited_by_user_id')->nullable();

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('edited_by_user_id', 'fk_legal_versions_editor')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('legal_document_versions', 'edited_by_user_id')) {
            Schema::table('legal_document_versions', function (Blueprint $table): void {
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign('fk_legal_versions_editor');
                }

                $table->dropColumn('edited_by_user_id');
            });
        }
    }
};
