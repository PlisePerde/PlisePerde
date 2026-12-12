<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which provider and order a payment finding is about, resolved once when it is written so the review queue can show and search
 * them (docs/06-panels/blueprints/admin-order.md §4.6). Findings of the other reports leave both empty. The foreign key exists on
 * MySQL only: adding one on SQLite rebuilds the table and drops its CHECK constraints.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reconciliation_findings', function (Blueprint $table): void {
            $table->string('provider', 32)->nullable()->after('subject_key');
            $table->unsignedBigInteger('order_id')->nullable()->after('provider');
            $table->index('order_id', 'ix_recon_findings_order');

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->foreign('order_id', 'fk_recon_findings_order')->references('id')->on('orders')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reconciliation_findings', function (Blueprint $table): void {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->dropForeign('fk_recon_findings_order');
            }

            $table->dropIndex('ix_recon_findings_order');
        });
        Schema::table('reconciliation_findings', function (Blueprint $table): void {
            $table->dropColumn(['provider', 'order_id']);
        });
    }
};
