<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Real-user Core Web Vitals samples (T-4.8.03): anonymous, no identifier, no URL; only consenting, sampled visitors report.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('web_vitals_samples', function (Blueprint $table): void {
            $table->id();
            $table->string('metric', 8);
            $table->unsignedBigInteger('value_milli');
            $table->string('page_type', 32);
            $table->string('device', 16);
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->dateTime('created_at');

            $table->index(['metric', 'created_at'], 'ix_web_vitals_metric');
        }, [
            'ck_web_vitals_metric' => "metric IN ('LCP','CLS','INP','TTFB','FCP')",
            'ck_web_vitals_device' => "device IN ('mobile','desktop')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('web_vitals_samples');
    }
};
