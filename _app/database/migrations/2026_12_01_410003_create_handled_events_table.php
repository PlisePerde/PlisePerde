<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Durable "this relay event was already handled" markers (SSY-04, S4-073). A cache wipe no longer lets a redelivered
 * event mail the customer a second time.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('handled_events', function (Blueprint $table): void {
            $table->id();
            $table->string('marker', 191)->collation('utf8mb4_0900_bin');
            $table->dateTime('created_at');

            $table->unique('marker', 'uq_handled_events_marker');
            $table->index('created_at', 'ix_handled_events_created');
        }, []);
    }

    public function down(): void
    {
        Schema::dropIfExists('handled_events');
    }
};
