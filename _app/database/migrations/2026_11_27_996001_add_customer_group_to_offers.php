<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customer group limit of an offer (docs/03-domain/campaigns.md KMP-41): an offer with a group shows only to signed-in members of
 * that group. The column is nullable and additive; every existing offer keeps showing to everyone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->unsignedBigInteger('customer_group_id')->nullable();
            $table->foreign('customer_group_id', 'fk_offers_customer_group')->references('id')->on('customer_groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            // SQLite keeps no constraint names, so it drops the foreign key by its column; MySQL drops it by the name given in up().
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['customer_group_id'] : 'fk_offers_customer_group');
            $table->dropColumn('customer_group_id');
        });
    }
};
