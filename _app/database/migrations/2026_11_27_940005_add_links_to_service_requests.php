<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            // The on-site service visit and the spare-part order a request led to (IAD-73, IAD-77, ADR 0134).
            $table->unsignedBigInteger('appointment_id')->nullable()->after('order_item_id');
            $table->unsignedBigInteger('part_order_id')->nullable()->after('appointment_id');
            $table->foreign('appointment_id', 'fk_service_requests_appointment')->references('id')->on('appointments')->nullOnDelete();
            $table->foreign('part_order_id', 'fk_service_requests_part_order')->references('id')->on('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['appointment_id'] : 'fk_service_requests_appointment');
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['part_order_id'] : 'fk_service_requests_part_order');
            $table->dropColumn(['appointment_id', 'part_order_id']);
        });
    }
};
