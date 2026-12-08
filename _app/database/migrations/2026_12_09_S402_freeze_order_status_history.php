<?php

declare(strict_types=1);

use App\Services\Database\OrderStatusHistoryGuard;
use Illuminate\Database\Migrations\Migration;

/**
 * C-004 (SONKONTROL, second part): the order status history refuses UPDATE and DELETE in the database. The audit log is already
 * update-proof (2026_12_01_500001) and keeps DELETE open on purpose: the retention task prunes old ordinary entries, so that
 * table is protected on the live server by taking the UPDATE/DELETE grant away from the application's database user.
 */
return new class extends Migration
{
    public function up(): void
    {
        OrderStatusHistoryGuard::install();
    }

    public function down(): void
    {
        OrderStatusHistoryGuard::remove();
    }
};
