<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff-only notes on a customer for the 360 view (docs/04-database/schema/customers.md `customer_notes`). Rows are only added.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('customer_notes', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_customer_notes_public_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('author_user_id')->nullable();
            $table->text('body');
            $table->dateTime('created_at');

            $table->index(['user_id', 'id'], 'ix_customer_notes_user');
            $table->foreign('user_id', 'fk_customer_notes_user')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('author_user_id', 'fk_customer_notes_author')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notes');
    }
};
