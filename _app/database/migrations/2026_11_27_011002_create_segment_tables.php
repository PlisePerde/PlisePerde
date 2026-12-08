<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rule based customer segments: the rules, and the materialized member list the scheduler recomputes (docs/04-database/schema/marketing.md section 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('segments', function (Blueprint $table): void {
            $table->id();
            $table->string('code_key', 64);
            $table->string('name', 100);
            $table->string('match_mode', 32)->default('all');
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_computed_at')->nullable();
            $table->timestamps();

            $table->unique('code_key', 'uq_segments_code_key');
        }, [
            'ck_segments_match_mode' => "match_mode in ('all', 'any')",
        ]);

        CheckedTable::create('segment_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('segment_id');
            $table->string('metric', 32);
            $table->string('operator', 8);
            $table->bigInteger('value_integer');
            $table->string('currency_code', 3)->nullable();
            $table->unsignedInteger('window_days')->nullable();

            $table->index('segment_id', 'ix_segment_rules_segment');
            $table->foreign('segment_id', 'fk_segment_rules_segment')->references('id')->on('segments')->cascadeOnDelete();
        }, [
            'ck_segment_rules_metric' => "metric in ('first_order', 'order_count', 'total_spent_minor', 'last_order_days_ago', 'customer_group', 'has_consent')",
            'ck_segment_rules_operator' => "operator in ('eq', 'gte', 'lte')",
            'ck_segment_rules_window' => 'window_days is null or window_days > 0',
        ]);

        CheckedTable::create('segment_members', function (Blueprint $table): void {
            $table->unsignedBigInteger('segment_id');
            $table->unsignedBigInteger('user_id');
            $table->dateTime('computed_at');

            $table->primary(['segment_id', 'user_id'], 'pk_segment_members');
            $table->foreign('segment_id', 'fk_segment_members_segment')->references('id')->on('segments')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_segment_members_user')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('segment_members');
        Schema::dropIfExists('segment_rules');
        Schema::dropIfExists('segments');
    }
};
