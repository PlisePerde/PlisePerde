<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One review invitation per order (docs/03-domain/automations.md OTM-41): the unique order keeps the hourly run from inviting twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('review_invites', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->dateTime('sent_at');

            $table->unique('order_id', 'uq_review_invites_order');
            $table->foreign('order_id', 'fk_review_invites_order')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_invites');
    }
};
