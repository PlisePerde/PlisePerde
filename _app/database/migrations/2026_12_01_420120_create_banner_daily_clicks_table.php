<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How often the buttons of a banner were pressed on each of the shop's days (BQ-04). A count only: nothing about the visitor,
 * and a press is counted only after analytics consent.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        CheckedTable::create('banner_daily_clicks', static function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('banner_id');
            $table->date('clicked_on');
            $table->unsignedBigInteger('clicks')->default(0);

            $table->unique(['banner_id', 'clicked_on'], 'uq_banner_clicks_day');
            $table->foreign('banner_id', 'fk_banner_clicks_banner')->references('id')->on('banners')->cascadeOnDelete();
        }, [
            'ck_banner_clicks_count' => 'clicks >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_daily_clicks');
    }
};
