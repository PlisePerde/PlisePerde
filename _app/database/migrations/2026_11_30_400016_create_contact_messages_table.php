<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messages and call-back requests sent through the contact page (K-12). Personal data: a handled row is anonymised after
 * `retention.request_retention_years`.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('contact_messages', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin')->unique('uq_contact_messages_public_id');
            $table->string('kind', 16)->collation('utf8mb4_0900_bin');
            $table->string('topic', 100)->nullable();
            $table->string('name', 150);
            $table->string('email', 254)->nullable();
            $table->string('phone', 16)->nullable();
            $table->string('preferred_time', 100)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 10);
            $table->string('status', 16)->collation('utf8mb4_0900_bin')->default('new');
            $table->text('internal_note')->nullable();
            $table->unsignedBigInteger('handled_by_user_id')->nullable();
            $table->dateTime('handled_at')->nullable();
            $table->dateTime('received_at');
            $table->datetimes();

            $table->index(['status', 'received_at'], 'ix_contact_messages_status');
            $table->foreign('handled_by_user_id', 'fk_contact_messages_handler')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_contact_messages_kind' => "kind IN ('message', 'callback')",
            'ck_contact_messages_status' => "status IN ('new', 'done')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
