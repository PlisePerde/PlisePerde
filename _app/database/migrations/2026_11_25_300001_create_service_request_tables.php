<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Service requests (docs/04-database/schema/customers.md `service_requests`, IAD-69…IAD-76). Appointments and
 * warranty registrations do not exist yet, so appointment_id, replacement_order_id and warranty_registration_id join
 * with their tables. Status history and notes live in activity_log (Q-118 proposal); evidence files get a table.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('service_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->string('contact_name', 200);
            $table->string('contact_phone', 32);
            $table->string('contact_email', 254)->nullable();
            $table->string('fault_type_key', 64);
            $table->text('description');
            $table->string('warranty_result', 32);
            $table->string('status', 32)->default('submitted');
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_service_requests_public_id');
            $table->foreign('user_id', 'fk_service_requests_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign(['order_id', 'order_item_id'], 'fk_service_requests_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
        }, [
            'ck_service_requests_status' => "status IN ('submitted','triaged','info_requested','remote_resolved','appointment_scheduled','part_shipped','resolved','declined','closed')",
            'ck_service_requests_result' => "warranty_result IN ('in_warranty','out_of_warranty','needs_inspection')",
            'ck_service_requests_fault' => "fault_type_key IN ('motor_not_working','remote_control','mechanism','fabric','installation','other')",
            'ck_service_requests_closed' => "(closed_at IS NOT NULL) = (status = 'closed')",
        ]);

        CheckedTable::create('service_request_files', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('service_request_id');
            $table->string('path', 255);
            $table->string('mime_type', 100);
            $table->dateTime('created_at')->nullable();

            $table->foreign('service_request_id', 'fk_service_request_files_request')->references('id')->on('service_requests')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_files');
        Schema::dropIfExists('service_requests');
    }
};
