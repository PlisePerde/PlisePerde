<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M-04: a staff member's own saved view of a list: the address parameters (tab, filters, search, sort) under a name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_table_views', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('screen', 64);
            $table->string('name', 80);
            $table->string('query_string', 2000);
            $table->datetimes();

            $table->unique(['user_id', 'screen', 'name'], 'uq_saved_views_name');
            $table->foreign('user_id', 'fk_saved_views_user')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_table_views');
    }
};
