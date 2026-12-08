<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How often a short link was followed on each of the shop's days (BY-04). A count only: nothing about the visitor.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        CheckedTable::create('short_link_daily_clicks', static function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('slug_id');
            $table->date('clicked_on');
            $table->unsignedBigInteger('clicks')->default(0);

            $table->unique(['slug_id', 'clicked_on'], 'uq_short_link_clicks_day');
            $table->foreign('slug_id', 'fk_short_link_clicks_slug')->references('id')->on('slugs')->cascadeOnDelete();
        }, [
            'ck_short_link_clicks_count' => 'clicks >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('short_link_daily_clicks');
    }
};
